<?php

declare(strict_types=1);

namespace App\Core;

use Transliterator;

final class Slugger
{
    private function __construct()
    {
    }

    public static function slugify(string $value, int $maxLength = 180, string $fallbackPrefix = 'item'): string
    {
        $maxLength = max(1, $maxLength);
        $trimmed = trim($value);

        if ($trimmed !== '') {
            $ascii = self::transliterateToAscii($trimmed);
            $normalized = strtolower($ascii);
            $normalized = (string) preg_replace('/[^a-z0-9]+/', '-', $normalized);
            $normalized = trim($normalized, '-');

            if ($normalized !== '') {
                $truncated = substr($normalized, 0, $maxLength);
                $truncated = rtrim($truncated, '-');
                if ($truncated !== '') {
                    return $truncated;
                }
            }
        }

        $fallback = $fallbackPrefix . '-' . bin2hex(random_bytes(4));

        return substr($fallback, 0, $maxLength);
    }

    /**
     * @param callable(string): bool $existsCheck
     */
    public static function makeUnique(string $baseSlug, callable $existsCheck, int $maxLength = 180): string
    {
        $maxLength = max(1, $maxLength);
        $base = rtrim(substr($baseSlug, 0, $maxLength), '-');
        if ($base === '') {
            $base = 'item';
        }

        if (!$existsCheck($base)) {
            return $base;
        }

        $suffix = 2;
        while (true) {
            $suffixStr = '-' . $suffix;
            $availableBaseLength = max(1, $maxLength - strlen($suffixStr));
            $truncatedBase = rtrim(substr($base, 0, $availableBaseLength), '-');
            if ($truncatedBase === '') {
                $truncatedBase = 'i';
            }

            $candidate = $truncatedBase . $suffixStr;
            if (!$existsCheck($candidate)) {
                return $candidate;
            }

            $suffix++;
        }
    }

    public static function isValid(string $slug, int $maxLength = 180): bool
    {
        if ($slug === '' || strlen($slug) > $maxLength) {
            return false;
        }

        return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1;
    }

    private static function transliterateToAscii(string $value): string
    {
        if (class_exists(Transliterator::class)) {
            $transliterator = Transliterator::create('Any-Latin; Latin-ASCII; Lower()');
            if ($transliterator !== null) {
                $result = $transliterator->transliterate($value);
                if (is_string($result) && $result !== '') {
                    return $result;
                }
            }
        }

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if (is_string($converted) && $converted !== '') {
                return $converted;
            }
        }

        return $value;
    }
}
