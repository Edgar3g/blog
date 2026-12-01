<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use DateTimeImmutable;

final readonly class Category
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $name,
        public string $description,
        public DateTimeImmutable $createdAt,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            slug: (string) $row['slug'],
            name: (string) $row['name'],
            description: (string) ($row['description'] ?? ''),
            createdAt: new DateTimeImmutable((string) $row['created_at']),
        );
    }
}
