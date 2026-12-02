<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Entity\User;

interface UserRepositoryInterface
{
    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    public function create(
        int $roleId,
        string $name,
        string $email,
        string $passwordHash,
        ?string $avatarPath = null,
        string $bio = '',
        bool $isActive = true,
    ): User;

    public function updatePasswordHash(int $id, string $passwordHash): void;

    public function countAll(): int;

    public function countActive(): int;

    /**
     * @return list<User>
     */
    public function findForAdmin(
        ?string $query = null,
        ?int $roleId = null,
        ?bool $isActive = null,
        int $limit = 15,
        int $offset = 0,
    ): array;

    public function countForAdmin(
        ?string $query = null,
        ?int $roleId = null,
        ?bool $isActive = null,
    ): int;

    public function emailExists(string $email, ?int $excludeUserId = null): bool;

    public function update(
        int $id,
        int $roleId,
        string $name,
        string $email,
        ?string $passwordHash,
        ?string $avatarPath,
        string $bio,
        bool $isActive,
    ): ?User;

    public function delete(int $id): bool;

    public function countPostsByUserId(int $userId): int;

    /**
     * @param list<string> $permissionSlugs
     */
    public function countActiveUsersWithAllPermissions(
        array $permissionSlugs,
        ?int $excludeUserId = null,
        ?int $excludeRoleId = null,
    ): int;
}
