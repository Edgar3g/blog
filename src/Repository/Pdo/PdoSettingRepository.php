<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Core\Database;
use App\Domain\Entity\Setting;
use App\Repository\Contract\SettingRepositoryInterface;

final class PdoSettingRepository implements SettingRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function findAll(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT key, value, type, updated_at FROM settings ORDER BY key ASC'
        );

        $settings = [];
        foreach ($rows as $row) {
            $setting = Setting::fromRow($row);
            $settings[$setting->key] = $setting;
        }

        return $settings;
    }

    public function findByKey(string $key): ?Setting
    {
        $row = $this->database->fetchOne(
            'SELECT key, value, type, updated_at FROM settings WHERE key = :key LIMIT 1',
            ['key' => $key]
        );

        return $row !== null ? Setting::fromRow($row) : null;
    }

    public function upsert(string $key, string $value, string $type = 'string'): void
    {
        $sql = <<<'SQL'
            INSERT INTO settings (key, value, type, updated_at)
            VALUES (:key, :value, :type, NOW())
            ON CONFLICT (key) DO UPDATE
            SET value = EXCLUDED.value, type = EXCLUDED.type, updated_at = NOW()
            SQL;

        $this->database->execute($sql, [
            'key' => $key,
            'value' => $value,
            'type' => $type,
        ]);
    }

    public function upsertMany(array $items): void
    {
        if ($items === []) {
            return;
        }

        $persist = function () use ($items): void {
            foreach ($items as $item) {
                $this->upsert($item['key'], $item['value'], $item['type']);
            }
        };

        if ($this->database->inTransaction()) {
            $persist();
            return;
        }

        $this->database->transaction($persist);
    }
}
