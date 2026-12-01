<?php

declare(strict_types=1);

namespace App\Core;

final class Config
{
    /** @param array<string, mixed> $items */
    public function __construct(private array $items = [])
    {
    }

    public static function loadDirectory(string $directory): self
    {
        $items = [];
        $files = glob(rtrim($directory, '/\\') . '/*.php');

        if ($files !== false) {
            sort($files, SORT_STRING);
            foreach ($files as $file) {
                $key = basename($file, '.php');
                $loaded = require $file;
                if (is_array($loaded)) {
                    $items[$key] = $loaded;
                }
            }
        }

        return new self($items);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->items)) {
            return $this->items[$key];
        }

        $segments = explode('.', $key);
        $current = $this->items;

        foreach ($segments as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return $default;
            }
            $current = $current[$segment];
        }

        return $current;
    }

    public function has(string $key): bool
    {
        $sentinel = new \stdClass();
        return $this->get($key, $sentinel) !== $sentinel;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->items;
    }

    public static function env(string $key, string $default = ''): string
    {
        $value = getenv($key);
        if ($value === false) {
            return $default;
        }

        return $value;
    }

    public static function envInt(string $key, int $default = 0): int
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            return $default;
        }

        return (int) $value;
    }

    public static function envBool(string $key, bool $default = false): bool
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOL);
    }
}
