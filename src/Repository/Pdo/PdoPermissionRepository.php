<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Core\Database;
use App\Domain\Entity\Permission;
use App\Repository\Contract\PermissionRepositoryInterface;
use PDO;

final class PdoPermissionRepository implements PermissionRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function findAll(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT id, slug, description FROM permissions ORDER BY slug ASC'
        );

        return array_map(static fn (array $row): Permission => Permission::fromRow($row), $rows);
    }

    public function findSlugsByRoleId(int $roleId): array
    {
        $sql = <<<'SQL'
            SELECT p.slug
            FROM permissions p
            JOIN role_permissions rp ON rp.permission_id = p.id
            WHERE rp.role_id = :role_id
            ORDER BY p.slug ASC
            SQL;

        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('role_id', $roleId, PDO::PARAM_INT);
        $stmt->execute();

        /** @var list<string> $slugs */
        $slugs = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);

        return array_values(array_map(static fn (mixed $slug): string => (string) $slug, $slugs));
    }

    public function findByIds(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn (int $id): bool => $id > 0
        )));

        if ($cleanIds === []) {
            return [];
        }

        $sql = <<<'SQL'
            SELECT id, slug, description
            FROM permissions
            WHERE id = ANY(string_to_array(:ids_csv, ',')::bigint[])
            ORDER BY slug ASC
            SQL;

        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('ids_csv', implode(',', $cleanIds), PDO::PARAM_STR);
        $stmt->execute();

        return array_map(
            static fn (array $row): Permission => Permission::fromRow($row),
            $stmt->fetchAll()
        );
    }
}
