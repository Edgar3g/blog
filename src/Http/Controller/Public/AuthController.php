<?php

declare(strict_types=1);

namespace App\Http\Controller\Public;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Translator;
use App\Core\ViewRenderer;
use App\Domain\Entity\User;
use App\Service\AuthService;
use App\Service\AuthorizationService;
use App\Service\SettingService;

final class AuthController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly AuthorizationService $authorization,
        private readonly SettingService $settings,
        private readonly ViewRenderer $view,
        private readonly Translator $translator,
        private readonly Session $session,
    ) {
    }

    public function showLogin(Request $request): Response
    {
        $user = $this->auth->currentUser();
        if ($user !== null) {
            return Response::redirect($this->defaultDestinationFor($user));
        }

        $loginError = $this->session->getFlash('login_error');
        $loginOld = $this->session->getFlash('login_old', []);
        $redirectTo = $this->resolveSafeRedirect($request->query('redirect'));
        $siteName = $this->siteName();

        return Response::html($this->view->render('admin/login', [
            'pageTitle' => $this->translator->translate('auth.login_title') . ' — ' . $siteName,
            'registrationEnabled' => $this->auth->isRegistrationEnabled(),
            'redirectTo' => $redirectTo,
            'errors' => is_string($loginError) && $loginError !== '' ? ['form' => $loginError] : [],
            'old' => is_array($loginOld) ? $loginOld : [],
            'flashes' => $this->collectFlashes(),
        ], 'layouts/auth'));
    }

    public function login(Request $request): Response
    {
        $rawEmail = $request->post('email', '');
        $rawPassword = $request->post('password', '');
        $rawRedirect = $request->post('redirect', '');
        $rawRemember = $request->post('remember', '');

        $email = is_string($rawEmail) ? $rawEmail : '';
        $password = is_string($rawPassword) ? $rawPassword : '';
        $redirectTo = $this->resolveSafeRedirect($rawRedirect);
        $remember = is_string($rawRemember) && in_array($rawRemember, ['1', 'on', 'true', 'yes'], true);

        $result = $this->auth->attemptLogin($email, $password, $remember);
        if ($result['user'] === null) {
            $errorKey = $result['errorKey'] ?? 'auth.invalid_credentials';
            $this->session->setFlash('login_error', $this->translator->translate($errorKey));
            $this->session->setFlash('login_old', [
                'email' => trim($email),
                'remember' => $remember,
            ]);

            $target = $redirectTo !== '' ? '/login?redirect=' . rawurlencode($redirectTo) : '/login';

            return Response::redirect($target);
        }

        $user = $result['user'];
        $this->session->setFlash('success', $this->translator->translate('auth.login_success', ['name' => $user->name]));

        $destination = $redirectTo !== '' ? $redirectTo : $this->defaultDestinationFor($user);

        return Response::redirect($destination);
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout();
        $this->session->setFlash('success', $this->translator->translate('auth.logout_success'));

        return Response::redirect('/');
    }

    public function showRegister(Request $request): Response
    {
        $user = $this->auth->currentUser();
        if ($user !== null) {
            return Response::redirect($this->defaultDestinationFor($user));
        }

        $registerErrors = $this->session->getFlash('register_errors', []);
        $registerOld = $this->session->getFlash('register_old', []);
        $siteName = $this->siteName();

        return Response::html($this->view->render('admin/register', [
            'pageTitle' => $this->translator->translate('auth.register_title') . ' — ' . $siteName,
            'registrationEnabled' => $this->auth->isRegistrationEnabled(),
            'errors' => is_array($registerErrors) ? $registerErrors : [],
            'old' => is_array($registerOld) ? $registerOld : [],
            'flashes' => $this->collectFlashes(),
        ], 'layouts/auth'));
    }

    public function register(Request $request): Response
    {
        if (!$this->auth->isRegistrationEnabled()) {
            throw HttpException::forbidden($this->translator->translate('auth.registration_disabled'));
        }

        $result = $this->auth->registerReader($request->post());
        if ($result['errors'] !== []) {
            if (isset($result['errors']['form'])) {
                $this->session->setFlash('error', $this->translator->translate($result['errors']['form']));
                return Response::redirect('/register');
            }

            $translatedErrors = [];
            foreach ($result['errors'] as $field => $errorKey) {
                $translatedErrors[$field] = $this->translator->translate($errorKey);
            }

            $rawName = $request->post('name', '');
            $rawEmail = $request->post('email', '');

            $this->session->setFlash('register_errors', $translatedErrors);
            $this->session->setFlash('register_old', [
                'name' => is_string($rawName) ? trim($rawName) : '',
                'email' => is_string($rawEmail) ? trim($rawEmail) : '',
            ]);

            return Response::redirect('/register');
        }

        $user = $result['user'];
        if ($user !== null) {
            $this->session->setFlash('success', $this->translator->translate('auth.register_success', ['name' => $user->name]));
        }

        return Response::redirect('/');
    }

    private function defaultDestinationFor(User $user): string
    {
        return $this->authorization->canAccessAdmin($user) ? '/admin' : '/';
    }

    private function siteName(): string
    {
        $siteData = $this->settings->publicViewData();

        return (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
    }

    private function resolveSafeRedirect(mixed $raw): string
    {
        if (!is_string($raw)) {
            return '';
        }

        $candidate = trim($raw);
        if (preg_match('#^/(?![/\\\\])[^\x00-\x1f\x7f]*$#', $candidate) !== 1) {
            return '';
        }

        $parsedPath = parse_url($candidate, PHP_URL_PATH);
        if (!is_string($parsedPath)) {
            return '';
        }

        $path = rtrim($parsedPath, '/') ?: '/';
        if (in_array($path, ['/login', '/register', '/logout'], true)) {
            return '';
        }

        return $candidate;
    }

    /**
     * @return array<string, string>
     */
    private function collectFlashes(): array
    {
        $flashes = [];
        foreach (['success', 'error', 'warning', 'info'] as $type) {
            $value = $this->session->getFlash($type);
            if (is_string($value) && $value !== '') {
                $flashes[$type] = $value;
            }
        }

        return $flashes;
    }
}
