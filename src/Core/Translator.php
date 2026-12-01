<?php

declare(strict_types=1);

namespace App\Core;

use App\Domain\Enum\Locale;
use DateTimeInterface;
use IntlDateFormatter;

final class Translator
{
    private Locale $locale;

    private string $dateFormat = 'd M Y';

    /** @var array<string, array<string, string>> */
    private array $catalogs = [];

    public function __construct(
        private readonly string $langPath,
        private Locale $defaultLocale = Locale::En,
        ?Locale $activeLocale = null,
    ) {
        $this->locale = $activeLocale ?? $defaultLocale;
    }

    public function setLocale(Locale $locale): void
    {
        $this->locale = $locale;
    }

    public function locale(): Locale
    {
        return $this->locale;
    }

    public function setDefaultLocale(Locale $locale): void
    {
        $this->defaultLocale = $locale;
    }

    public function setDateFormat(string $format): void
    {
        $this->dateFormat = in_array($format, ['d M Y', 'Y-m-d', 'd/m/Y'], true)
            ? $format
            : 'd M Y';
    }

    /** @param array<string, string|int|float> $params */
    public function translate(string $key, array $params = []): string
    {
        $message = $this->lookup($this->locale, $key)
            ?? $this->lookup($this->defaultLocale, $key)
            ?? $this->lookup(Locale::En, $key)
            ?? $key;

        if ($params === []) {
            return $message;
        }

        $replacements = [];
        foreach ($params as $paramKey => $paramValue) {
            $replacements[':' . $paramKey] = (string) $paramValue;
        }

        return strtr($message, $replacements);
    }

    public function formatDate(DateTimeInterface $date, int $dateStyle = IntlDateFormatter::MEDIUM): string
    {
        if ($this->dateFormat === 'Y-m-d' || $this->dateFormat === 'd/m/Y') {
            return $date->format($this->dateFormat);
        }

        $formatter = new IntlDateFormatter(
            $this->locale->intlLocale(),
            $dateStyle,
            IntlDateFormatter::NONE,
            $date->getTimezone()
        );

        $formatted = $formatter->format($date);
        if ($formatted === false) {
            return $date->format('d M Y');
        }

        return $formatted;
    }

    private function lookup(Locale $locale, string $key): ?string
    {
        $catalog = $this->loadCatalog($locale);
        return $catalog[$key] ?? null;
    }

    /** @return array<string, string> */
    private function loadCatalog(Locale $locale): array
    {
        if (isset($this->catalogs[$locale->value])) {
            return $this->catalogs[$locale->value];
        }

        $file = rtrim($this->langPath, '/\\') . DIRECTORY_SEPARATOR . $locale->value . '.php';
        if (!is_file($file)) {
            $this->catalogs[$locale->value] = [];
            return [];
        }

        $loaded = require $file;
        $this->catalogs[$locale->value] = is_array($loaded) ? $loaded : [];

        return $this->catalogs[$locale->value];
    }
}
