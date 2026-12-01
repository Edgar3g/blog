<?php

declare(strict_types=1);

namespace App\Domain\Enum;

enum Locale: string
{
    case En = 'en';
    case PtAo = 'pt-AO';
    case Fr = 'fr';

    public function intlLocale(): string
    {
        return match ($this) {
            self::En => 'en_US',
            self::PtAo => 'pt_AO',
            self::Fr => 'fr_FR',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::En => 'English',
            self::PtAo => 'Português (AO)',
            self::Fr => 'Français',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::En => 'EN',
            self::PtAo => 'PT (AO)',
            self::Fr => 'FR',
        };
    }

    public static function tryFromInput(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim($value));

        return match ($normalized) {
            'en', 'en-us', 'en_us', 'en-gb', 'en_gb' => self::En,
            'pt-ao', 'pt_ao', 'pt' => self::PtAo,
            'fr', 'fr-fr', 'fr_fr' => self::Fr,
            default => null,
        };
    }
}
