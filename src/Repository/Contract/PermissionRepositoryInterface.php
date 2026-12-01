<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Entity\Permission;

interface PermissionRepositoryInterface
{
    /**
     * @return list<Permission>
     */
    public function findAll(): array;

    /**
     * @return list<string>
     */
    public function findSlugsByRoleId(int $roleId): array;

    /**
     * @param list<int> $ids
     * @return list<Permission>
     */
    public function findByIds(array $ids): array;
}
