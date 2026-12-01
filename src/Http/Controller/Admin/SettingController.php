<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Translator;
use App\Core\ViewRenderer;
use App\Domain\Enum\Locale;
use App\Service\SettingService;

final class SettingController
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly ViewRenderer $view,
        private readonly Translator $translator,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request): Response
    {
        $errors = $this->session->getFlash('settings_errors', []);
        $old = $this->session->getFlash('settings_old', []);

        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $title = $this->translator->translate('admin.settings.title');

        return Response::html($this->view->render('admin/settings/index', [
            'pageTitle' => $title . ' — ' . $siteName,
            'topbarTitle' => $title,
            'values' => $this->settings->formValues(),
            'errors' => is_array($errors) ? $errors : [],
            'old' => is_array($old) ? $old : [],
            'supportedLocales' => Locale::cases(),
            'dateFormats' => SettingService::ALLOWED_DATE_FORMATS,
            'flashes' => $this->collectFlashes(),
        ], 'layouts/admin'));
    }

    public function update(Request $request): Response
    {
        $input = $request->post();
        $result = $this->settings->updateMany($input);

        if ($result['errors'] !== []) {
            $this->session->setFlash('settings_errors', $this->translateErrors($result['errors']));
            $this->session->setFlash('settings_old', $input);

            return Response::redirect('/admin/settings');
        }

        $this->session->setFlash('success', $this->translator->translate('admin.settings.updated_success'));

        return Response::redirect('/admin/settings');
    }

    /**
     * @param array<string, string> $errorKeys
     * @return array<string, string>
     */
    private function translateErrors(array $errorKeys): array
    {
        $translated = [];
        foreach ($errorKeys as $field => $key) {
            $translated[$field] = $this->translator->translate($key);
        }

        return $translated;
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
