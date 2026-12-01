<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Translator;
use App\Core\ViewRenderer;
use App\Domain\Entity\Role;
use App\Service\RoleService;
use App\Service\SettingService;

final class RoleController
{
    public function __construct(
        private readonly RoleService $roles,
        private readonly SettingService $settings,
        private readonly ViewRenderer $view,
        private readonly Translator $translator,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request): Response
    {
        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $title = $this->translator->translate('admin.roles.title');

        return Response::html($this->view->render('admin/roles/index', [
            'pageTitle' => $title . ' — ' . $siteName,
            'topbarTitle' => $title,
            'rolesWithCounts' => $this->roles->allWithUserCounts(),
            'totalPermissionsCount' => count($this->roles->allPermissions()),
            'flashes' => $this->collectFlashes(),
        ], 'layouts/admin'));
    }

    public function create(Request $request): Response
    {
        $errors = $this->session->getFlash('role_errors', []);
        $old = $this->session->getFlash('role_old', []);

        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $title = $this->translator->translate('admin.roles.create_title');

        return Response::html($this->view->render('admin/roles/form', [
            'pageTitle' => $title . ' — ' . $siteName,
            'topbarTitle' => $title,
            'role' => null,
            'groupedPermissions' => $this->roles->groupedPermissions(),
            'errors' => is_array($errors) ? $errors : [],
            'old' => is_array($old) ? $old : [],
            'flashes' => $this->collectFlashes(),
        ], 'layouts/admin'));
    }

    public function store(Request $request): Response
    {
        $input = $request->post();
        $result = $this->roles->create($input);

        if ($result['errors'] !== []) {
            $this->session->setFlash('role_errors', $this->translateErrors($result['errors']));
            $this->session->setFlash('role_old', $input);

            return Response::redirect('/admin/roles/create');
        }

        $this->session->setFlash('success', $this->translator->translate('admin.roles.created_success'));

        return Response::redirect('/admin/roles');
    }

    public function edit(Request $request): Response
    {
        $role = $this->findRoleOrFail($request);

        $errors = $this->session->getFlash('role_errors', []);
        $old = $this->session->getFlash('role_old', []);

        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $title = $this->translator->translate('admin.roles.edit_title');

        return Response::html($this->view->render('admin/roles/form', [
            'pageTitle' => $title . ' — ' . $siteName,
            'topbarTitle' => $title,
            'role' => $role,
            'groupedPermissions' => $this->roles->groupedPermissions(),
            'errors' => is_array($errors) ? $errors : [],
            'old' => is_array($old) ? $old : [],
            'flashes' => $this->collectFlashes(),
        ], 'layouts/admin'));
    }

    public function update(Request $request): Response
    {
        $existing = $this->findRoleOrFail($request);
        $input = $request->post();

        $result = $this->roles->update($existing, $input);
        if ($result['errors'] !== []) {
            $this->session->setFlash('role_errors', $this->translateErrors($result['errors']));
            $this->session->setFlash('role_old', $input);

            return Response::redirect('/admin/roles/' . $existing->id . '/edit');
        }

        $this->session->setFlash('success', $this->translator->translate('admin.roles.updated_success'));

        return Response::redirect('/admin/roles');
    }

    public function delete(Request $request): Response
    {
        $existing = $this->findRoleOrFail($request);

        $result = $this->roles->delete($existing);
        if ($result['errorKey'] !== null) {
            $this->session->setFlash('error', $this->translator->translate($result['errorKey']));

            return Response::redirect('/admin/roles');
        }

        $this->session->setFlash('success', $this->translator->translate('admin.roles.deleted_success'));

        return Response::redirect('/admin/roles');
    }

    private function findRoleOrFail(Request $request): Role
    {
        $id = (int) $request->route('id', 0);
        if ($id <= 0) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        $role = $this->roles->findById($id);
        if ($role === null) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        return $role;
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
