<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Slugger;
use App\Domain\Entity\Permission;
use App\Domain\Entity\Role;
use App\Repository\Contract\PermissionRepositoryInterface;
use App\Repository\Contract\RoleRepositoryInterface;
use App\Repository\Contract\UserRepositoryInterface;
use PDOException;

final class RoleService
{
    /** @var list<string> */
    private const array PROTECTED_ADMIN_PERMISSIONS = [
        'admin.access',
        'users.manage',
        'roles.manage',
    ];

    /** @var list<string> */
    private const array ADMIN_MANAGER_PERMISSIONS = [
        'admin.access',
        'users.manage',
    ];

    /** @var array<string, list<string>> */
    private const array PERMISSION_GROUPS = [
        'access' => ['admin.access'],
        'posts' => [
            'posts.create',
            'posts.edit_own',
            'posts.edit_any',
            'posts.publish',
            'posts.delete_own',
            'posts.delete_any',
        ],
        'taxonomy' => ['categories.manage', 'tags.manage', 'comments.moderate'],
        'system' => ['users.manage', 'roles.manage', 'settings.manage'],
    ];

    public function __construct(
        private readonly RoleRepositoryInterface $roles,
        private readonly PermissionRepositoryInterface $permissions,
        private readonly UserRepositoryInterface $users,
    ) {
    }

    /**
     * @return list<Role>
     */
    public function all(): array
    {
        return $this->roles->findAll();
    }

    /**
     * @return list<array{role: Role, userCount: int}>
     */
    public function allWithUserCounts(): array
    {
        return $this->roles->findAllWithUserCounts();
    }

    /**
     * @return list<Permission>
     */
    public function allPermissions(): array
    {
        return $this->permissions->findAll();
    }

    /**
     * @return array<string, list<Permission>>
     */
    public function groupedPermissions(): array
    {
        $all = $this->permissions->findAll();
        $bySlug = [];
        foreach ($all as $permission) {
            $bySlug[$permission->slug] = $permission;
        }

        $grouped = [];
        $assignedSlugs = [];
        foreach (self::PERMISSION_GROUPS as $groupKey => $slugs) {
            $grouped[$groupKey] = [];
            foreach ($slugs as $slug) {
                if (isset($bySlug[$slug])) {
                    $grouped[$groupKey][] = $bySlug[$slug];
                    $assignedSlugs[$slug] = true;
                }
            }
        }

        foreach ($all as $permission) {
            if (!isset($assignedSlugs[$permission->slug])) {
                $grouped['system'][] = $permission;
            }
        }

        return $grouped;
    }

    public function findById(int $id): ?Role
    {
        return $this->roles->findById($id);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{role: ?Role, errors: array<string, string>}
     */
    public function create(array $input): array
    {
        $normalized = $this->validateAndNormalize($input, null);
        if ($normalized['errors'] !== []) {
            return ['role' => null, 'errors' => $normalized['errors']];
        }

        $role = $this->roles->create(
            slug: $normalized['slug'],
            name: $normalized['name'],
            description: $normalized['description'],
            permissionIds: $normalized['permission_ids'],
        );

        return ['role' => $role, 'errors' => []];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{role: ?Role, errors: array<string, string>}
     */
    public function update(Role $existing, array $input): array
    {
        $normalized = $this->validateAndNormalize($input, $existing);
        if ($normalized['errors'] !== []) {
            return ['role' => null, 'errors' => $normalized['errors']];
        }

        $role = $this->roles->update(
            id: $existing->id,
            slug: $normalized['slug'],
            name: $normalized['name'],
            description: $normalized['description'],
            permissionIds: $normalized['permission_ids'],
        );

        return ['role' => $role, 'errors' => []];
    }

    /**
     * @return array{deleted: bool, errorKey: ?string}
     */
    public function delete(Role $role): array
    {
        if ($role->isSystem) {
            return ['deleted' => false, 'errorKey' => 'admin.roles.delete_blocked_system'];
        }

        if ($this->roles->countUsersByRoleId($role->id) > 0) {
            return ['deleted' => false, 'errorKey' => 'admin.roles.delete_blocked_users'];
        }

        try {
            $deleted = $this->roles->delete($role->id);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23503') {
                return ['deleted' => false, 'errorKey' => 'admin.roles.delete_blocked_users'];
            }
            throw $exception;
        }

        return ['deleted' => $deleted, 'errorKey' => null];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{
     *     name: string,
     *     slug: string,
     *     description: string,
     *     permission_ids: list<int>,
     *     errors: array<string, string>,
     * }
     */
    private function validateAndNormalize(array $input, ?Role $existing): array
    {
        $errors = [];

        $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors['name'] = 'admin.roles.error_name_required';
        }

        $excludeId = $existing?->id;
        if ($existing !== null && $existing->isSystem) {
            $slug = $existing->slug;
        } else {
            $rawSlug = is_string($input['slug'] ?? null) ? strtolower(trim($input['slug'])) : '';
            $slug = '';
            if ($rawSlug === '') {
                $base = Slugger::slugify($name, 64, 'role');
                $slug = Slugger::makeUnique(
                    $base,
                    fn (string $candidate): bool => $this->roles->slugExists($candidate, $excludeId),
                    64
                );
            } elseif (!Slugger::isValid($rawSlug, 64)) {
                $errors['slug'] = 'admin.roles.error_slug_invalid';
            } elseif ($this->roles->slugExists($rawSlug, $excludeId)) {
                $errors['slug'] = 'admin.roles.error_slug_taken';
            } else {
                $slug = $rawSlug;
            }
        }

        $description = is_string($input['description'] ?? null) ? trim($input['description']) : '';
        if (mb_strlen($description) > 1000) {
            $description = mb_substr($description, 0, 1000);
        }

        $rawPermissionIds = is_array($input['permission_ids'] ?? null) ? $input['permission_ids'] : [];
        $scalarPermissionIds = array_filter($rawPermissionIds, 'is_scalar');
        $requestedIds = array_values(array_unique(array_filter(
            array_map('intval', $scalarPermissionIds),
            static fn (int $id): bool => $id > 0
        )));

        $validPermissions = $this->permissions->findByIds($requestedIds);
        $validIds = array_map(static fn (Permission $p): int => $p->id, $validPermissions);
        $validSlugs = array_map(static fn (Permission $p): string => $p->slug, $validPermissions);

        if ($existing !== null && $existing->slug === 'admin') {
            foreach (self::PROTECTED_ADMIN_PERMISSIONS as $requiredSlug) {
                if (!in_array($requiredSlug, $validSlugs, true)) {
                    $errors['permissions'] = 'admin.roles.error_admin_protected_permissions';
                    break;
                }
            }
        } elseif (
            $existing !== null
            && $this->hasAdminManagerPermissions($existing->permissionSlugs)
            && !$this->hasAdminManagerPermissions($validSlugs)
        ) {
            $activeUsersOnRole = $this->users->countForAdmin(null, $existing->id, true);
            if ($activeUsersOnRole > 0) {
                $remainingOther = $this->users->countActiveUsersWithAllPermissions(
                    self::ADMIN_MANAGER_PERMISSIONS,
                    null,
                    $existing->id
                );
                if ($remainingOther === 0) {
                    $errors['permissions'] = 'admin.roles.error_last_admin_role';
                }
            }
        }

        return [
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'permission_ids' => $validIds,
            'errors' => $errors,
        ];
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
}
