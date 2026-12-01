<?php

declare(strict_types=1);

namespace App\Core;

final class Autoloader
{
    /** @var array<string, string> */
    private array $prefixes = [];

    public function addNamespace(string $prefix, string $baseDir): void
    {
        $normalizedPrefix = trim($prefix, '\\') . '\\';
        $normalizedDir = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR;
        $this->prefixes[$normalizedPrefix] = $normalizedDir;
    }

    public function register(): void
    {
        spl_autoload_register([$this, 'loadClass']);
    }

    public function loadClass(string $class): bool
    {
        $className = ltrim($class, '\\');

        foreach ($this->prefixes as $prefix => $baseDir) {
            if (!str_starts_with($className, $prefix)) {
                continue;
            }

            $relativeClass = substr($className, strlen($prefix));
            $file = $baseDir . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

            if (is_file($file)) {
                require_once $file;
                return true;
            }
        }

        return false;
    }
}
