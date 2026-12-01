<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use DateTimeImmutable;

final readonly class Setting
{
    public function __construct(
        public string $key,
        public string $value,
        public string $type,
        public DateTimeImmutable $updatedAt,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            key: (string) $row['key'],
            value: (string) ($row['value'] ?? ''),
            type: (string) ($row['type'] ?? 'string'),
            updatedAt: new DateTimeImmutable((string) $row['updated_at']),
        );
    }

    public function asBool(): bool
    {
        return filter_var($this->value, FILTER_VALIDATE_BOOL);
    }

    public function asInt(): int
    {
        return (int) $this->value;
    }
}
