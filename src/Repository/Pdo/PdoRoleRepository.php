<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Core\Database;
use App\Domain\Entity\Role;
use App\Repository\Contract\RoleRepositoryInterface;
use PDO;

final class PdoRoleRepository implements RoleRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function findAll(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT id, slug, name, description, is_system, created_at FROM roles ORDER BY id ASC'
        );

        if ($rows === []) {
            return [];
        }

        $roleIds = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $permSql = <<<'SQL'
            SELECT rp.role_id, p.slug
            FROM role_permissions rp
            JOIN permissions p ON p.id = rp.permission_id
            WHERE rp.role_id = ANY(string_to_array(:role_ids_csv, ',')::bigint[])
            ORDER BY p.slug ASC
            SQL;

        $stmt = $this->database->connection()->prepare($permSql);
        $stmt->bindValue('role_ids_csv', implode(',', $roleIds), PDO::PARAM_STR);
        $stmt->execute();

        /** @var array<int, list<string>> $slugsByRole */
        $slugsByRole = [];
        foreach ($stmt->fetchAll() as $permRow) {
            $slugsByRole[(int) $permRow['role_id']][] = (string) $permRow['slug'];
        }

        return array_map(
            static fn (array $row): Role => Role::fromRow($row, $slugsByRole[(int) $row['id']] ?? []),
            $rows
        );
    }

    public function findById(int $id): ?Role
    {
        $sql = 'SELECT id, slug, name, description, is_system, created_at FROM roles WHERE id = :id LIMIT 1';
        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        return Role::fromRow($row, $this->getPermissionSlugs((int) $row['id']));
    }

    public function findBySlug(string $slug): ?Role
    {
        $sql = 'SELECT id, slug, name, description, is_system, created_at FROM roles WHERE slug = :slug LIMIT 1';
        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        return Role::fromRow($row, $this->getPermissionSlugs((int) $row['id']));
    }

    public function getPermissionSlugs(int $roleId): array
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

        $slugs = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);

        return array_values(array_map(static fn (mixed $slug): string => (string) $slug, $slugs));
    }

    public function findAllWithUserCounts(): array
    {
        $sql = <<<'SQL'
            SELECT r.id, r.slug, r.name, r.description, r.is_system, r.created_at,
                   COUNT(u.id) AS user_count
            FROM roles r
            LEFT JOIN users u ON u.role_id = r.id
            GROUP BY r.id
            ORDER BY r.id ASC
            SQL;

        $rows = $this->database->fetchAll($sql);
        if ($rows === []) {
            return [];
        }

        $roleIds = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $permSql = <<<'SQL'
            SELECT rp.role_id, p.slug
            FROM role_permissions rp
            JOIN permissions p ON p.id = rp.permission_id
            WHERE rp.role_id = ANY(string_to_array(:role_ids_csv, ',')::bigint[])
            ORDER BY p.slug ASC
            SQL;

        $stmt = $this->database->connection()->prepare($permSql);
        $stmt->bindValue('role_ids_csv', implode(',', $roleIds), PDO::PARAM_STR);
        $stmt->execute();

        /** @var array<int, list<string>> $slugsByRole */
        $slugsByRole = [];
        foreach ($stmt->fetchAll() as $permRow) {
            $slugsByRole[(int) $permRow['role_id']][] = (string) $permRow['slug'];
        }

        $result = [];
        foreach ($rows as $row) {
            $roleId = (int) $row['id'];
            $result[] = [
                'role' => Role::fromRow($row, $slugsByRole[$roleId] ?? []),
                'userCount' => (int) $row['user_count'],
            ];
        }

        return $result;
    }

    public function slugExists(string $slug, ?int $excludeRoleId = null): bool
    {
        if ($excludeRoleId !== null) {
            $sql = 'SELECT 1 FROM roles WHERE slug = :slug AND id <> :exclude_id LIMIT 1';
            $stmt = $this->database->connection()->prepare($sql);
            $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
            $stmt->bindValue('exclude_id', $excludeRoleId, PDO::PARAM_INT);
        } else {
            $sql = 'SELECT 1 FROM roles WHERE slug = :slug LIMIT 1';
            $stmt = $this->database->connection()->prepare($sql);
            $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
        }

        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    public function countUsersByRoleId(int $roleId): int
    {
        $stmt = $this->database->connection()->prepare('SELECT COUNT(*) FROM users WHERE role_id = :role_id');
        $stmt->bindValue('role_id', $roleId, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function create(string $slug, string $name, string $description, array $permissionIds = []): Role
    {
        $persist = function () use ($slug, $name, $description, $permissionIds): Role {
            $sql = <<<'SQL'
                INSERT INTO roles (slug, name, description, is_system)
                VALUES (:slug, :name, :description, FALSE)
                RETURNING id
                SQL;

            $stmt = $this->database->connection()->prepare($sql);
            $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
            $stmt->bindValue('name', $name, PDO::PARAM_STR);
            $stmt->bindValue('description', $description, PDO::PARAM_STR);
            $stmt->execute();

            $id = (int) $stmt->fetchColumn();
            $this->syncPermissions($id, $permissionIds);

            $created = $this->findById($id);
            if ($created === null) {
                throw new \RuntimeException('Failed to reload newly created role.');
            }

            return $created;
        };

        if ($this->database->inTransaction()) {
            return $persist();
        }

        /** @var Role */
        return $this->database->transaction($persist);
    }

    public function update(int $id, string $slug, string $name, string $description, array $permissionIds = []): ?Role
    {
        $persist = function () use ($id, $slug, $name, $description, $permissionIds): ?Role {
            $sql = <<<'SQL'
                UPDATE roles
                SET slug = :slug,
                    name = :name,
                    description = :description
                WHERE id = :id
                SQL;

            $stmt = $this->database->connection()->prepare($sql);
            $stmt->bindValue('id', $id, PDO::PARAM_INT);
            $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
            $stmt->bindValue('name', $name, PDO::PARAM_STR);
            $stmt->bindValue('description', $description, PDO::PARAM_STR);
            $stmt->execute();

            if ($stmt->rowCount() === 0 && $this->findById($id) === null) {
                return null;
            }

            $this->syncPermissions($id, $permissionIds);

            return $this->findById($id);
        };

        if ($this->database->inTransaction()) {
            return $persist();
        }

        /** @var Role|null */
        return $this->database->transaction($persist);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->database->connection()->prepare('DELETE FROM roles WHERE id = :id');
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function syncPermissions(int $roleId, array $permissionIds): void
    {
        $sync = function () use ($roleId, $permissionIds): void {
            $deleteStmt = $this->database->connection()->prepare('DELETE FROM role_permissions WHERE role_id = :role_id');
            $deleteStmt->bindValue('role_id', $roleId, PDO::PARAM_INT);
            $deleteStmt->execute();

            $cleanIds = array_values(array_unique(array_filter(
                array_map('intval', array_filter($permissionIds, 'is_scalar')),
                static fn (int $value): bool => $value > 0
            )));

            if ($cleanIds === []) {
                return;
            }

            $insertSql = <<<'SQL'
                INSERT INTO role_permissions (role_id, permission_id)
                SELECT CAST(:role_id AS BIGINT), p.id
                FROM permissions p
                WHERE p.id = ANY(string_to_array(:permission_ids_csv, ',')::bigint[])
                ON CONFLICT DO NOTHING
                SQL;

            $insertStmt = $this->database->connection()->prepare($insertSql);
            $insertStmt->bindValue('role_id', $roleId, PDO::PARAM_INT);
            $insertStmt->bindValue('permission_ids_csv', implode(',', $cleanIds), PDO::PARAM_STR);
            $insertStmt->execute();
        };

        if ($this->database->inTransaction()) {
            $sync();
            return;
        }

        $this->database->transaction($sync);
    }
}
