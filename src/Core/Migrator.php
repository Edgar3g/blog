<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use RuntimeException;
use Throwable;

final class Migrator
{
    private const int ADVISORY_LOCK_KEY = 84729103;

    public function __construct(
        private readonly Database $database,
        private readonly string $migrationsPath,
        private readonly string $seedsPath,
    ) {
    }

    public function migrateAndSeed(): void
    {
        $this->database->withAdvisoryLock(self::ADVISORY_LOCK_KEY, function (Database $db): void {
            $pdo = $db->connection();
            $this->ensureMigrationsTable($pdo);
            $applied = $this->getAppliedVersions($pdo);

            $this->applyDirectory($pdo, $this->migrationsPath, '', $applied);
            $this->applyDirectory($pdo, $this->seedsPath, 'seed:', $applied);
        });
    }

    /** @return list<string> */
    public function appliedVersions(): array
    {
        $rows = $this->database->fetchAll('SELECT version FROM schema_migrations ORDER BY version ASC');

        return array_map(
            static fn (array $row): string => (string) $row['version'],
            $rows
        );
    }

    private function ensureMigrationsTable(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                version VARCHAR(120) PRIMARY KEY,
                applied_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )'
        );
    }

    /** @return array<string, true> */
    private function getAppliedVersions(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT version FROM schema_migrations');
        $versions = [];

        if ($stmt !== false) {
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $version) {
                $versions[(string) $version] = true;
            }
        }

        return $versions;
    }

    /** @param array<string, true> $applied */
    private function applyDirectory(PDO $pdo, string $directory, string $prefix, array &$applied): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $files = glob(rtrim($directory, '/\\') . '/*.sql');
        if ($files === false || $files === []) {
            return;
        }

        sort($files, SORT_STRING);

        foreach ($files as $file) {
            $version = $prefix . basename($file);
            if (isset($applied[$version])) {
                continue;
            }

            $sql = file_get_contents($file);
            if ($sql === false) {
                throw new RuntimeException(sprintf('Failed to read SQL file "%s".', $file));
            }

            $pdo->beginTransaction();

            try {
                if (trim($sql) !== '') {
                    $pdo->exec($sql);
                }

                $stmt = $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (:version)');
                $stmt->execute(['version' => $version]);
                $pdo->commit();
                $applied[$version] = true;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw new RuntimeException(
                    sprintf('Migration "%s" failed: %s', $version, $e->getMessage()),
                    0,
                    $e
                );
            }
        }
    }
}
