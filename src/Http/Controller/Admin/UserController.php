<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Translator;
use App\Core\ViewRenderer;
use App\Domain\Entity\User;
use App\Service\MediaUploadService;
use App\Service\RoleService;
use App\Service\SettingService;
use App\Service\UserService;

final class UserController
{
    public function __construct(
        private readonly UserService $users,
        private readonly RoleService $roles,
        private readonly MediaUploadService $media,
        private readonly SettingService $settings,
        private readonly ViewRenderer $view,
        private readonly Translator $translator,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request): Response
    {
        $this->requireUser($request);

        $rawQuery = $request->query('q');
        $query = is_string($rawQuery) && trim($rawQuery) !== '' ? trim($rawQuery) : null;

        $rawRole = $request->query('role_id');
        if ($rawRole === null || $rawRole === '') {
            $rawRole = $request->query('role');
        }
        $roleId = is_scalar($rawRole) && (int) $rawRole > 0 ? (int) $rawRole : null;

        $rawStatus = $request->query('status');
        $statusValue = is_string($rawStatus) ? trim($rawStatus) : '';
        $isActive = match ($statusValue) {
            'active' => true,
            'inactive' => false,
            default => null,
        };

        $page = max(1, (int) $request->query('page', 1));
        $paginated = $this->users->listForAdmin($query, $roleId, $isActive, $page);

        $allRoles = $this->roles->all();
        $adminManagerRoleIds = [];
        foreach ($allRoles as $role) {
            if (in_array('admin.access', $role->permissionSlugs, true) && in_array('users.manage', $role->permissionSlugs, true)) {
                $adminManagerRoleIds[] = $role->id;
            }
        }

        $activeAdminManagersCount = $this->users->countActiveAdminManagers();
        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $title = $this->translator->translate('admin.users.title');

        return Response::html($this->view->render('admin/users/index', [
            'pageTitle' => $title . ' — ' . $siteName,
            'topbarTitle' => $title,
            'users' => $paginated->items,
            'total' => $paginated->total,
            'page' => $paginated->page,
            'perPage' => $paginated->perPage,
            'totalPages' => $paginated->totalPages(),
            'roles' => $allRoles,
            'adminManagerRoleIds' => $adminManagerRoleIds,
            'activeAdminManagersCount' => $activeAdminManagersCount,
            'filters' => [
                'q' => $query ?? '',
                'role_id' => $roleId !== null ? (string) $roleId : '',
                'status' => $isActive === true ? 'active' : ($isActive === false ? 'inactive' : ''),
            ],
            'flashes' => $this->collectFlashes(),
        ], 'layouts/admin'));
    }

    public function create(Request $request): Response
    {
        $this->requireUser($request);

        $errors = $this->session->getFlash('user_errors', []);
        $old = $this->session->getFlash('user_old', []);

        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $title = $this->translator->translate('admin.users.create_title');

        return Response::html($this->view->render('admin/users/form', [
            'pageTitle' => $title . ' — ' . $siteName,
            'topbarTitle' => $title,
            'user' => null,
            'roles' => $this->roles->all(),
            'isLastActiveAdmin' => false,
            'errors' => is_array($errors) ? $errors : [],
            'old' => is_array($old) ? $old : [],
            'flashes' => $this->collectFlashes(),
        ], 'layouts/admin'));
    }

    public function store(Request $request): Response
    {
        $this->requireUser($request);
        $postInput = $request->post();
        $safeOld = $this->sanitizeOldInput($postInput);

        $uploadedAvatarPath = null;
        $avatarFile = $request->file('avatar');
        if ($this->media->hasUpload($avatarFile)) {
            $uploadResult = $this->media->upload($avatarFile ?? [], 'avatars');
            if ($uploadResult['errorKey'] !== null) {
                $this->session->setFlash('user_errors', [
                    'avatar' => $this->translator->translate($uploadResult['errorKey']),
                ]);
                $this->session->setFlash('user_old', $safeOld);

                return Response::redirect('/admin/users/create');
            }
            $uploadedAvatarPath = $uploadResult['path'];
        }

        $result = $this->users->createForAdmin($postInput, $uploadedAvatarPath);
        if ($result['errors'] !== []) {
            $this->media->delete($uploadedAvatarPath);
            $this->session->setFlash('user_errors', $this->translateErrors($result['errors']));
            $this->session->setFlash('user_old', $safeOld);

            return Response::redirect('/admin/users/create');
        }

        $this->session->setFlash('success', $this->translator->translate('admin.users.created_success'));

        return Response::redirect('/admin/users');
    }

    public function edit(Request $request): Response
    {
        $this->requireUser($request);
        $user = $this->findUserOrFail($request);

        $errors = $this->session->getFlash('user_errors', []);
        $old = $this->session->getFlash('user_old', []);
        $isLastActiveAdmin = $user->isActive
            && $user->hasPermission('admin.access')
            && $user->hasPermission('users.manage')
            && $this->users->countActiveAdminManagers() <= 1;

        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $title = $this->translator->translate('admin.users.edit_title');

        return Response::html($this->view->render('admin/users/form', [
            'pageTitle' => $title . ' — ' . $siteName,
            'topbarTitle' => $title,
            'user' => $user,
            'roles' => $this->roles->all(),
            'isLastActiveAdmin' => $isLastActiveAdmin,
            'errors' => is_array($errors) ? $errors : [],
            'old' => is_array($old) ? $old : [],
            'flashes' => $this->collectFlashes(),
        ], 'layouts/admin'));
    }

    public function update(Request $request): Response
    {
        $actor = $this->requireUser($request);
        $existing = $this->findUserOrFail($request);
        $postInput = $request->post();
        $safeOld = $this->sanitizeOldInput($postInput);

        $uploadedAvatarPath = null;
        $avatarFile = $request->file('avatar');
        if ($this->media->hasUpload($avatarFile)) {
            $uploadResult = $this->media->upload($avatarFile ?? [], 'avatars');
            if ($uploadResult['errorKey'] !== null) {
                $this->session->setFlash('user_errors', [
                    'avatar' => $this->translator->translate($uploadResult['errorKey']),
                ]);
                $this->session->setFlash('user_old', $safeOld);

                return Response::redirect('/admin/users/' . $existing->id . '/edit');
            }
            $uploadedAvatarPath = $uploadResult['path'];
        }

        $rawRemoveAvatar = $request->post('remove_avatar', '');
        $removeAvatar = is_scalar($rawRemoveAvatar) && in_array((string) $rawRemoveAvatar, ['1', 'on', 'true', 'yes'], true);

        $result = $this->users->updateForAdmin($actor, $existing, $postInput, $uploadedAvatarPath, $removeAvatar);
        if ($result['errors'] !== []) {
            $this->media->delete($uploadedAvatarPath);
            $this->session->setFlash('user_errors', $this->translateErrors($result['errors']));
            $this->session->setFlash('user_old', $safeOld);

            return Response::redirect('/admin/users/' . $existing->id . '/edit');
        }

        $updatedUser = $result['user'];
        if (!$updatedUser instanceof User) {
            $this->media->delete($uploadedAvatarPath);
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        if ($existing->avatarPath !== null && $existing->avatarPath !== $updatedUser->avatarPath) {
            $this->media->delete($existing->avatarPath);
        }

        $this->session->setFlash('success', $this->translator->translate('admin.users.updated_success'));

        return Response::redirect('/admin/users');
    }

    public function delete(Request $request): Response
    {
        $actor = $this->requireUser($request);
        $target = $this->findUserOrFail($request);

        $result = $this->users->deleteForAdmin($actor, $target);
        if ($result['errorKey'] !== null) {
            $this->session->setFlash('error', $this->translator->translate($result['errorKey']));

            return Response::redirect('/admin/users');
        }

        if ($result['deleted'] && $target->avatarPath !== null) {
            $this->media->delete($target->avatarPath);
        }

        $this->session->setFlash('success', $this->translator->translate('admin.users.deleted_success'));

        return Response::redirect('/admin/users');
    }

    private function requireUser(Request $request): User
    {
        $user = $request->attribute('auth_user');
        if (!$user instanceof User) {
            throw HttpException::unauthorized();
        }

        return $user;
    }

    private function findUserOrFail(Request $request): User
    {
        $id = (int) $request->route('id', 0);
        if ($id <= 0) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        $user = $this->users->findById($id);
        if ($user === null) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        return $user;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function sanitizeOldInput(array $input): array
    {
        unset($input['password'], $input['password_confirmation']);

        return $input;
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
