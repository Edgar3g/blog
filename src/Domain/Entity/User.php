<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use DateTimeImmutable;

final readonly class User
{
    /**
     * @param list<string> $permissionSlugs
     */
    public function __construct(
        public int $id,
        public int $roleId,
        public string $name,
        public string $email,
        public string $passwordHash,
        public ?string $avatarPath,
        public string $bio,
        public bool $isActive,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
        public ?string $roleSlug = null,
        public ?string $roleName = null,
        public array $permissionSlugs = [],
        public int $postCount = 0,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     * @param list<string> $permissionSlugs
     */
    public static function fromRow(array $row, array $permissionSlugs = []): self
    {
        return new self(
            id: (int) $row['id'],
            roleId: (int) $row['role_id'],
            name: (string) $row['name'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password_hash'],
            avatarPath: isset($row['avatar_path']) && $row['avatar_path'] !== '' ? (string) $row['avatar_path'] : null,
            bio: (string) ($row['bio'] ?? ''),
            isActive: filter_var($row['is_active'] ?? true, FILTER_VALIDATE_BOOL),
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            updatedAt: new DateTimeImmutable((string) $row['updated_at']),
            roleSlug: isset($row['role_slug']) ? (string) $row['role_slug'] : null,
            roleName: isset($row['role_name']) ? (string) $row['role_name'] : null,
            permissionSlugs: $permissionSlugs,
            postCount: (int) ($row['post_count'] ?? 0),
        );
    }

    /**
     * @param list<string> $permissionSlugs
     */
    public function withPermissions(array $permissionSlugs): self
    {
        return new self(
            id: $this->id,
            roleId: $this->roleId,
            name: $this->name,
            email: $this->email,
            passwordHash: $this->passwordHash,
            avatarPath: $this->avatarPath,
            bio: $this->bio,
            isActive: $this->isActive,
            createdAt: $this->createdAt,
            updatedAt: $this->updatedAt,
            roleSlug: $this->roleSlug,
            roleName: $this->roleName,
            permissionSlugs: array_values($permissionSlugs),
            postCount: $this->postCount,
        );
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissionSlugs, true);
    }

    /**
     * @param list<string> $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }
}
