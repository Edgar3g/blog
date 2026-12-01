<?php

declare(strict_types=1);

namespace App\Domain\Enum;

enum PostStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function labelKey(): string
    {
        return match ($this) {
            self::Draft => 'status.draft',
            self::Published => 'status.published',
            self::Archived => 'status.archived',
        };
    }

    public static function tryFromInput(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        return self::tryFrom(strtolower(trim($value)));
    }
}
