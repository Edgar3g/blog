<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use DateTimeImmutable;

final readonly class Role
{
    /**
     * @param list<string> $permissionSlugs
     */
    public function __construct(
        public int $id,
        public string $slug,
        public string $name,
        public string $description,
        public bool $isSystem,
        public DateTimeImmutable $createdAt,
        public array $permissionSlugs = [],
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
            slug: (string) $row['slug'],
            name: (string) $row['name'],
            description: (string) ($row['description'] ?? ''),
            isSystem: filter_var($row['is_system'] ?? false, FILTER_VALIDATE_BOOL),
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            permissionSlugs: $permissionSlugs,
        );
    }

    /**
     * @param list<string> $permissionSlugs
     */
    public function withPermissions(array $permissionSlugs): self
    {
        return new self(
            id: $this->id,
            slug: $this->slug,
            name: $this->name,
            description: $this->description,
            isSystem: $this->isSystem,
            createdAt: $this->createdAt,
            permissionSlugs: array_values($permissionSlugs),
        );
    }
}
