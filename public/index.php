<?php

declare(strict_types=1);

use App\Core\Autoloader;
use App\Core\Config;
use App\Core\Container;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Migrator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\Translator;
use App\Core\ViewRenderer;
use App\Domain\Enum\Locale;
use App\Http\Middleware\LocaleMiddleware;
use App\Service\AuthService;
use App\Service\AuthorizationService;
use App\Service\CategoryService;
use App\Service\SettingService;

$rootPath = dirname(__DIR__);

require_once $rootPath . '/src/Core/Autoloader.php';

$autoloader = new Autoloader();
$autoloader->addNamespace('App', $rootPath . '/src');
$autoloader->register();

$config = Config::loadDirectory($rootPath . '/config');
date_default_timezone_set((string) $config->get('app.timezone', 'UTC'));

$container = new Container();
$container->instance(Config::class, $config);

$database = Database::fromConfig($config);
$container->instance(Database::class, $database);

$migrator = new Migrator(
    $database,
    (string) $config->get('app.paths.migrations', $rootPath . '/database/migrations'),
    (string) $config->get('app.paths.seeds', $rootPath . '/database/seeds')
);
$container->instance(Migrator::class, $migrator);

$session = new Session((array) $config->get('app.session', []));
$container->instance(Session::class, $session);

$csrf = new Csrf($session);
$container->instance(Csrf::class, $csrf);

$defaultLocale = Locale::tryFromInput((string) $config->get('app.default_locale', 'en')) ?? Locale::En;
$translator = new Translator(
    (string) $config->get('app.paths.lang', $rootPath . '/resources/lang'),
    $defaultLocale
);
$container->instance(Translator::class, $translator);

$view = new ViewRenderer(
    (string) $config->get('app.paths.templates', $rootPath . '/templates'),
    $translator,
    $csrf
);
$container->instance(ViewRenderer::class, $view);

$router = new Router($container);
$container->instance(Router::class, $router);

$registerServices = require $rootPath . '/config/services.php';
$registerServices($container);

$session->start();

try {
    $migrator->migrateAndSeed();
} catch (Throwable $e) {
    error_log('[Nosso Blog] Startup migration failed: ' . $e->getMessage());
}

$registerRoutes = require $rootPath . '/config/routes.php';
$registerRoutes($router);

$request = Request::fromGlobals();
$view->share('currentUri', $request->fullUri());
$view->share('siteSettings', []);
$view->share('navCategories', []);
$currentUser = null;
$canAccessAdmin = false;
$view->share('currentUser', null);
$view->share('canAccessAdmin', false);
$view->share('userPermissions', []);
$view->share('showAuthLinks', true);

try {
    $settingService = $container->make(SettingService::class);
    $translator->setDateFormat($settingService->dateFormat());
    $categoryService = $container->make(CategoryService::class);
    $authService = $container->make(AuthService::class);
    $authorizationService = $container->make(AuthorizationService::class);

    $currentUser = $authService->currentUser();
    $canAccessAdmin = $currentUser !== null && $authorizationService->canAccessAdmin($currentUser);

    $view->share('siteSettings', $settingService->publicViewData());
    $view->share('navCategories', $categoryService->allWithPublishedCount());
    $view->share('currentUser', $currentUser);
    $view->share('canAccessAdmin', $canAccessAdmin);
    $view->share('userPermissions', $currentUser !== null ? $currentUser->permissionSlugs : []);
} catch (Throwable $e) {
    error_log('[Nosso Blog] Failed to share global view data: ' . $e->getMessage());
}

$ensureLocaleForError = static function () use ($container, $request): void {
    try {
        if ($request->attribute('locale') === null) {
            $container->make(LocaleMiddleware::class)->process(
                $request,
                static fn (): Response => new Response()
            );
        }
    } catch (Throwable) {
    }
};

try {
    $response = $router->dispatch($request);
} catch (HttpException $e) {
    $ensureLocaleForError();
    $statusCode = $e->statusCode();
    $headers = $e->headers();

    if ($request->wantsJson()) {
        $response = Response::json([
            'error' => $e->getMessage() !== '' ? $e->getMessage() : 'HTTP Error',
            'status' => $statusCode,
        ], $statusCode, $headers);
    } else {
        $titleKey = match ($statusCode) {
            400 => 'error.bad_request_title',
            403 => 'error.forbidden_title',
            404 => 'error.not_found_title',
            405 => 'error.method_not_allowed',
            503 => 'error.service_unavailable',
            default => 'error.server_error_title',
        };
        $messageKey = match ($statusCode) {
            400 => 'error.bad_request_message',
            403 => 'error.forbidden_message',
            404 => 'error.not_found_message',
            405 => 'error.method_not_allowed',
            503 => 'error.service_unavailable',
            default => 'error.server_error_message',
        };

        $isAdminForbidden = $statusCode === 403 && str_starts_with($request->path(), '/admin');
        $errorTemplate = $isAdminForbidden
            ? 'admin/forbidden'
            : ($statusCode === 404 ? 'public/not_found' : 'public/error');
        $errorLayout = ($isAdminForbidden && $canAccessAdmin) ? 'layouts/admin' : 'layouts/public';

        try {
            $html = $view->render($errorTemplate, [
                'pageTitle' => $statusCode . ' — ' . $translator->translate($titleKey),
                'topbarTitle' => $translator->translate($titleKey),
                'statusCode' => $statusCode,
                'errorTitle' => $translator->translate($titleKey),
                'errorMessage' => $translator->translate($messageKey),
            ], $errorLayout);
            $response = Response::html($html, $statusCode, $headers);
        } catch (Throwable) {
            $response = Response::html(
                '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>' . $statusCode . '</title></head><body><h1>' . $statusCode . '</h1></body></html>',
                $statusCode,
                $headers
            );
        }
    }
} catch (Throwable $e) {
    $ensureLocaleForError();
    error_log('[Nosso Blog] Unhandled exception: ' . $e->getMessage());
    $debug = (bool) $config->get('app.debug', false);

    if ($request->wantsJson()) {
        $payload = ['error' => $translator->translate('error.server_error_title'), 'status' => 500];
        if ($debug) {
            $payload['detail'] = $e->getMessage();
        }
        $response = Response::json($payload, 500);
    } else {
        try {
            $html = $view->render('public/error', [
                'pageTitle' => '500 — ' . $translator->translate('error.server_error_title'),
                'statusCode' => 500,
                'errorTitle' => $translator->translate('error.server_error_title'),
                'errorMessage' => $debug ? $e->getMessage() : $translator->translate('error.server_error_message'),
            ]);
            $response = Response::html($html, 500);
        } catch (Throwable) {
            $response = Response::html(
                '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>500</title></head><body><h1>500</h1></body></html>',
                500
            );
        }
    }
}

$response->send();
