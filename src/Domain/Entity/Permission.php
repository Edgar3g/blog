<?php

declare(strict_types=1);

namespace App\Domain\Entity;

final readonly class Permission
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $description,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            slug: (string) $row['slug'],
            description: (string) ($row['description'] ?? ''),
        );
    }
}
