<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Entity\Role;

interface RoleRepositoryInterface
{
    /**
     * @return list<Role>
     */
    public function findAll(): array;

    public function findById(int $id): ?Role;

    public function findBySlug(string $slug): ?Role;

    /**
     * @return list<string>
     */
    public function getPermissionSlugs(int $roleId): array;

    /**
     * @return list<array{role: Role, userCount: int}>
     */
    public function findAllWithUserCounts(): array;

    public function slugExists(string $slug, ?int $excludeRoleId = null): bool;

    public function countUsersByRoleId(int $roleId): int;

    /**
     * @param list<int> $permissionIds
     */
    public function create(string $slug, string $name, string $description, array $permissionIds = []): Role;

    /**
     * @param list<int> $permissionIds
     */
    public function update(int $id, string $slug, string $name, string $description, array $permissionIds = []): ?Role;

    public function delete(int $id): bool;

    /**
     * @param list<int> $permissionIds
     */
    public function syncPermissions(int $roleId, array $permissionIds): void;
}
