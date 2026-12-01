<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Dto\PaginatedUsers;
use App\Domain\Entity\User;
use App\Repository\Contract\RoleRepositoryInterface;
use App\Repository\Contract\UserRepositoryInterface;
use PDOException;

final class UserService
{
    private const int ADMIN_PER_PAGE = 15;

    /** @var list<string> */
    private const array ADMIN_MANAGER_PERMISSIONS = ['admin.access', 'users.manage'];

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly RoleRepositoryInterface $roles,
    ) {
    }

    public function listForAdmin(
        ?string $query = null,
        ?int $roleId = null,
        ?bool $isActive = null,
        int $page = 1,
    ): PaginatedUsers {
        $perPage = self::ADMIN_PER_PAGE;
        $maxSafePage = max(1, intdiv(PHP_INT_MAX - 1, $perPage));
        $page = max(1, min($page, $maxSafePage));
        $normalizedQuery = ($query !== null && trim($query) !== '')
            ? mb_substr(trim($query), 0, 120)
            : null;

        $total = $this->users->countForAdmin($normalizedQuery, $roleId, $isActive);
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;
        $items = $total > 0
            ? $this->users->findForAdmin($normalizedQuery, $roleId, $isActive, $perPage, $offset)
            : [];

        return new PaginatedUsers($items, $total, $page, $perPage);
    }

    public function findById(int $id): ?User
    {
        return $this->users->findById($id);
    }

    public function countActiveAdminManagers(): int
    {
        return $this->users->countActiveUsersWithAllPermissions(self::ADMIN_MANAGER_PERMISSIONS);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{user: ?User, errors: array<string, string>}
     */
    public function createForAdmin(array $input, ?string $uploadedAvatarPath): array
    {
        $errors = [];

        $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors['name'] = 'admin.users.error_name_required';
        }

        $email = is_string($input['email'] ?? null) ? mb_strtolower(trim($input['email'])) : '';
        if ($email === '' || strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'admin.users.error_email_invalid';
        } elseif ($this->users->emailExists($email)) {
            $errors['email'] = 'admin.users.error_email_taken';
        }

        $roleId = is_scalar($input['role_id'] ?? null) ? (int) $input['role_id'] : 0;
        $targetRole = $roleId > 0 ? $this->roles->findById($roleId) : null;
        if ($targetRole === null) {
            $errors['role_id'] = 'admin.users.error_role_invalid';
        }

        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        if (strlen($password) < 8 || strlen($password) > 255) {
            $errors['password'] = 'admin.users.error_password_length';
        } elseif (array_key_exists('password_confirmation', $input)) {
            $confirm = is_string($input['password_confirmation']) ? $input['password_confirmation'] : '';
            if ($confirm !== $password) {
                $errors['password_confirmation'] = 'admin.users.error_password_mismatch';
            }
        }

        $bio = $this->normalizeBio($input['bio'] ?? null);
        $isActive = $this->normalizeBool($input['is_active'] ?? null);
        $avatarPath = $this->resolveAvatarPath($input, $uploadedAvatarPath, false, null, $errors);

        if ($errors !== []) {
            return ['user' => null, 'errors' => $errors];
        }

        $user = $this->users->create(
            roleId: $roleId,
            name: $name,
            email: $email,
            passwordHash: password_hash($password, PASSWORD_DEFAULT),
            avatarPath: $avatarPath,
            bio: $bio,
            isActive: $isActive,
        );

        return ['user' => $user, 'errors' => []];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{user: ?User, errors: array<string, string>}
     */
    public function updateForAdmin(
        User $actor,
        User $existing,
        array $input,
        ?string $uploadedAvatarPath,
        bool $removeAvatar,
    ): array {
        $errors = [];

        $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors['name'] = 'admin.users.error_name_required';
        }

        $email = is_string($input['email'] ?? null) ? mb_strtolower(trim($input['email'])) : '';
        if ($email === '' || strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'admin.users.error_email_invalid';
        } elseif ($this->users->emailExists($email, $existing->id)) {
            $errors['email'] = 'admin.users.error_email_taken';
        }

        $roleId = is_scalar($input['role_id'] ?? null) ? (int) $input['role_id'] : 0;
        $targetRole = $roleId > 0 ? $this->roles->findById($roleId) : null;
        if ($targetRole === null) {
            $errors['role_id'] = 'admin.users.error_role_invalid';
        }

        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        $passwordHash = null;
        if ($password !== '') {
            if (strlen($password) < 8 || strlen($password) > 255) {
                $errors['password'] = 'admin.users.error_password_length';
            } elseif (array_key_exists('password_confirmation', $input)) {
                $confirm = is_string($input['password_confirmation']) ? $input['password_confirmation'] : '';
                if ($confirm !== $password) {
                    $errors['password_confirmation'] = 'admin.users.error_password_mismatch';
                }
            }

            if (!isset($errors['password'], $errors['password_confirmation'])) {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            }
        } elseif (is_string($input['password_confirmation'] ?? null) && $input['password_confirmation'] !== '') {
            $errors['password_confirmation'] = 'admin.users.error_password_mismatch';
        }

        $bio = $this->normalizeBio($input['bio'] ?? null);
        $isActive = $this->normalizeBool($input['is_active'] ?? null);
        $avatarPath = $this->resolveAvatarPath($input, $uploadedAvatarPath, $removeAvatar, $existing->avatarPath, $errors);

        if ($existing->id === $actor->id && !$isActive) {
            $errors['is_active'] = 'admin.users.error_cannot_deactivate_self';
        }

        $targetIsAdminManager = $targetRole !== null && $this->hasAdminManagerPermissions($targetRole->permissionSlugs);
        if ($existing->id === $actor->id && $targetRole !== null && !$targetIsAdminManager) {
            $errors['role_id'] = 'admin.users.error_cannot_demote_self';
        }

        $wasActiveAdminManager = $existing->isActive && $this->hasAdminManagerPermissions($existing->permissionSlugs);
        $willBeActiveAdminManager = $isActive && $targetIsAdminManager;
        if ($wasActiveAdminManager && !$willBeActiveAdminManager) {
            $remaining = $this->users->countActiveUsersWithAllPermissions(self::ADMIN_MANAGER_PERMISSIONS, $existing->id);
            if ($remaining === 0) {
                $guardField = $isActive ? 'role_id' : 'is_active';
                if (!isset($errors[$guardField])) {
                    $errors[$guardField] = 'admin.users.error_last_admin';
                }
            }
        }

        if ($errors !== []) {
            return ['user' => null, 'errors' => $errors];
        }

        $updated = $this->users->update(
            id: $existing->id,
            roleId: $roleId,
            name: $name,
            email: $email,
            passwordHash: $passwordHash,
            avatarPath: $avatarPath,
            bio: $bio,
            isActive: $isActive,
        );

        return ['user' => $updated, 'errors' => []];
    }

    /**
     * @return array{deleted: bool, errorKey: ?string}
     */
    public function deleteForAdmin(User $actor, User $target): array
    {
        if ($target->id === $actor->id) {
            return ['deleted' => false, 'errorKey' => 'admin.users.error_cannot_delete_self'];
        }

        if ($target->isActive && $this->hasAdminManagerPermissions($target->permissionSlugs)) {
            $remaining = $this->users->countActiveUsersWithAllPermissions(self::ADMIN_MANAGER_PERMISSIONS, $target->id);
            if ($remaining === 0) {
                return ['deleted' => false, 'errorKey' => 'admin.users.error_last_admin'];
            }
        }

        if ($this->users->countPostsByUserId($target->id) > 0) {
            return ['deleted' => false, 'errorKey' => 'admin.users.delete_blocked_posts'];
        }

        try {
            $deleted = $this->users->delete($target->id);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23503') {
                return ['deleted' => false, 'errorKey' => 'admin.users.delete_blocked_posts'];
            }
            throw $exception;
        }

        return ['deleted' => $deleted, 'errorKey' => null];
    }

    /**
     * @param list<string> $permissionSlugs
     */
    private function hasAdminManagerPermissions(array $permissionSlugs): bool
    {
        foreach (self::ADMIN_MANAGER_PERMISSIONS as $requiredSlug) {
            if (!in_array($requiredSlug, $permissionSlugs, true)) {
                return false;
            }
        }

        return true;
    }

    private function normalizeBio(mixed $rawBio): string
    {
        $bio = is_string($rawBio) ? trim($rawBio) : '';
        if (mb_strlen($bio) > 1000) {
            return mb_substr($bio, 0, 1000);
        }

        return $bio;
    }

    private function normalizeBool(mixed $value): bool
    {
        return is_scalar($value) && in_array((string) $value, ['1', 'on', 'true', 'yes'], true);
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, string> $errors
     */
    private function resolveAvatarPath(
        array $input,
        ?string $uploadedAvatarPath,
        bool $removeAvatar,
        ?string $existingAvatarPath,
        array &$errors,
    ): ?string {
        if ($uploadedAvatarPath !== null) {
            return $uploadedAvatarPath;
        }

        if ($removeAvatar) {
            return null;
        }

        if (array_key_exists('avatar_url', $input)) {
            $rawUrl = is_string($input['avatar_url']) ? trim($input['avatar_url']) : '';
            if ($rawUrl === '') {
                return null;
            }
            if (strlen($rawUrl) > 500 || !$this->isValidMediaUrl($rawUrl)) {
                $errors['avatar_url'] = 'admin.users.error_avatar_url_invalid';
                return $existingAvatarPath;
            }

            return $rawUrl;
        }

        return $existingAvatarPath;
    }

    private function isValidMediaUrl(string $url): bool
    {
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }

        if (str_starts_with($url, '/')) {
            return !str_starts_with($url, '//')
                && !str_contains($url, '\\')
                && !str_contains($url, '..');
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        return is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true);
    }
}
