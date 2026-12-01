<?php

declare(strict_types=1);

namespace App\Domain\Enum;

enum CommentStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function labelKey(): string
    {
        return match ($this) {
            self::Pending => 'status.pending',
            self::Approved => 'status.approved',
            self::Rejected => 'status.rejected',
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
