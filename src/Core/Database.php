<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

final class Database
{
    private ?PDO $pdo = null;

    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly string $database,
        private readonly string $username,
        private readonly string $password,
    ) {
    }

    public static function fromConfig(Config $config): self
    {
        return new self(
            host: (string) $config->get('database.host', 'db'),
            port: (int) $config->get('database.port', 5432),
            database: (string) $config->get('database.database', 'nosso_blog'),
            username: (string) $config->get('database.username', 'nosso_blog'),
            password: (string) $config->get('database.password', 'nosso_blog_secret'),
        );
    }

    public function connection(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s', $this->host, $this->port, $this->database);

        $this->pdo = new PDO($dsn, $this->username, $this->password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
        ]);

        return $this->pdo;
    }

    /**
     * @param array<int|string, mixed> $params
     * @return array<string, mixed>|null
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->connection()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<int|string, mixed> $params
     * @return list<array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->connection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /** @param array<int|string, mixed> $params */
    public function fetchColumn(string $sql, array $params = [], int $column = 0): mixed
    {
        $stmt = $this->connection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn($column);
    }

    /** @param array<int|string, mixed> $params */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->connection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    public function lastInsertId(?string $sequence = null): string
    {
        return $this->connection()->lastInsertId($sequence);
    }

    public function beginTransaction(): bool
    {
        return $this->connection()->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->connection()->commit();
    }

    public function rollBack(): bool
    {
        return $this->connection()->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->connection()->inTransaction();
    }

    public function transaction(callable $callback): mixed
    {
        $this->beginTransaction();

        try {
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->inTransaction()) {
                $this->rollBack();
            }
            throw $e;
        }
    }

    public function withAdvisoryLock(int $key, callable $callback): mixed
    {
        $pdo = $this->connection();
        $lockStmt = $pdo->prepare('SELECT pg_advisory_lock(:key)');
        $lockStmt->execute(['key' => $key]);

        try {
            return $callback($this);
        } finally {
            $unlockStmt = $pdo->prepare('SELECT pg_advisory_unlock(:key)');
            $unlockStmt->execute(['key' => $key]);
        }
    }

    public function ping(): bool
    {
        try {
            $result = $this->fetchColumn('SELECT 1');
            return (int) $result === 1;
        } catch (Throwable) {
            return false;
        }
    }
}
