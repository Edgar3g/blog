<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Entity\Setting;

interface SettingRepositoryInterface
{
    /**
     * @return array<string, Setting>
     */
    public function findAll(): array;

    public function findByKey(string $key): ?Setting;

    public function upsert(string $key, string $value, string $type = 'string'): void;

    /**
     * @param list<array{key: string, value: string, type: string}> $items
     */
    public function upsertMany(array $items): void;
}
