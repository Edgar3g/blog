<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Core\Database;
use App\Domain\Entity\User;
use App\Repository\Contract\PermissionRepositoryInterface;
use App\Repository\Contract\UserRepositoryInterface;
use PDO;

final class PdoUserRepository implements UserRepositoryInterface
{
    public function __construct(
        private readonly Database $database,
        private readonly PermissionRepositoryInterface $permissions,
    ) {
    }

    public function findById(int $id): ?User
    {
        $sql = <<<'SQL'
            SELECT u.id, u.role_id, u.name, u.email, u.password_hash, u.avatar_path,
                   u.bio, u.is_active, u.created_at, u.updated_at,
                   r.slug AS role_slug, r.name AS role_name
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE u.id = :id
            LIMIT 1
            SQL;

        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        return User::fromRow($row, $this->permissions->findSlugsByRoleId((int) $row['role_id']));
    }

    public function findByEmail(string $email): ?User
    {
        $sql = <<<'SQL'
            SELECT u.id, u.role_id, u.name, u.email, u.password_hash, u.avatar_path,
                   u.bio, u.is_active, u.created_at, u.updated_at,
                   r.slug AS role_slug, r.name AS role_name
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE LOWER(u.email) = LOWER(:email)
            LIMIT 1
            SQL;

        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('email', $email, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        return User::fromRow($row, $this->permissions->findSlugsByRoleId((int) $row['role_id']));
    }

    public function create(
        int $roleId,
        string $name,
        string $email,
        string $passwordHash,
        ?string $avatarPath = null,
        string $bio = '',
        bool $isActive = true,
    ): User {
        $sql = <<<'SQL'
            INSERT INTO users (role_id, name, email, password_hash, avatar_path, bio, is_active)
            VALUES (:role_id, :name, :email, :password_hash, :avatar_path, :bio, :is_active)
            RETURNING id
            SQL;

        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('role_id', $roleId, PDO::PARAM_INT);
        $stmt->bindValue('name', $name, PDO::PARAM_STR);
        $stmt->bindValue('email', $email, PDO::PARAM_STR);
        $stmt->bindValue('password_hash', $passwordHash, PDO::PARAM_STR);
        $stmt->bindValue('avatar_path', $avatarPath, $avatarPath === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue('bio', $bio, PDO::PARAM_STR);
        $stmt->bindValue('is_active', $isActive, PDO::PARAM_BOOL);
        $stmt->execute();

        $id = (int) $stmt->fetchColumn();
        $created = $this->findById($id);
        if ($created === null) {
            throw new \RuntimeException('Failed to reload newly created user.');
        }

        return $created;
    }

    public function updatePasswordHash(int $id, string $passwordHash): void
    {
        $sql = 'UPDATE users SET password_hash = :password_hash, updated_at = NOW() WHERE id = :id';
        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->bindValue('password_hash', $passwordHash, PDO::PARAM_STR);
        $stmt->execute();
    }

    public function countAll(): int
    {
        return (int) $this->database->fetchColumn('SELECT COUNT(*) FROM users');
    }

    public function countActive(): int
    {
        return (int) $this->database->fetchColumn('SELECT COUNT(*) FROM users WHERE is_active = TRUE');
    }

    public function findForAdmin(
        ?string $query = null,
        ?int $roleId = null,
        ?bool $isActive = null,
        int $limit = 15,
        int $offset = 0,
    ): array {
        [$whereSql, $params] = $this->buildAdminFilter($query, $roleId, $isActive);

        $sql = <<<'SQL'
            SELECT u.id, u.role_id, u.name, u.email, u.password_hash, u.avatar_path,
                   u.bio, u.is_active, u.created_at, u.updated_at,
                   r.slug AS role_slug, r.name AS role_name,
                   (SELECT COUNT(*) FROM posts p WHERE p.author_id = u.id) AS post_count
            FROM users u
            JOIN roles r ON r.id = u.role_id
            SQL;

        if ($whereSql !== '') {
            $sql .= ' WHERE ' . $whereSql;
        }

        $sql .= ' ORDER BY u.created_at DESC, u.id DESC LIMIT CAST(:limit AS BIGINT) OFFSET CAST(:offset AS BIGINT)';

        $stmt = $this->database->connection()->prepare($sql);
        $this->bindFilterParams($stmt, $params);
        $stmt->bindValue('limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();

        return array_map(static fn (array $row): User => User::fromRow($row), $rows);
    }

    public function countForAdmin(
        ?string $query = null,
        ?int $roleId = null,
        ?bool $isActive = null,
    ): int {
        [$whereSql, $params] = $this->buildAdminFilter($query, $roleId, $isActive);

        $sql = 'SELECT COUNT(*) FROM users u';
        if ($whereSql !== '') {
            $sql .= ' WHERE ' . $whereSql;
        }

        $stmt = $this->database->connection()->prepare($sql);
        $this->bindFilterParams($stmt, $params);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function emailExists(string $email, ?int $excludeUserId = null): bool
    {
        if ($excludeUserId !== null) {
            $sql = 'SELECT 1 FROM users WHERE LOWER(email) = LOWER(:email) AND id <> :exclude_id LIMIT 1';
            $stmt = $this->database->connection()->prepare($sql);
            $stmt->bindValue('email', $email, PDO::PARAM_STR);
            $stmt->bindValue('exclude_id', $excludeUserId, PDO::PARAM_INT);
        } else {
            $sql = 'SELECT 1 FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1';
            $stmt = $this->database->connection()->prepare($sql);
            $stmt->bindValue('email', $email, PDO::PARAM_STR);
        }

        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    public function update(
        int $id,
        int $roleId,
        string $name,
        string $email,
        ?string $passwordHash,
        ?string $avatarPath,
        string $bio,
        bool $isActive,
    ): ?User {
        $setClauses = [
            'role_id = :role_id',
            'name = :name',
            'email = :email',
            'avatar_path = :avatar_path',
            'bio = :bio',
            'is_active = :is_active',
            'updated_at = NOW()',
        ];

        if ($passwordHash !== null) {
            $setClauses[] = 'password_hash = :password_hash';
        }

        $sql = 'UPDATE users SET ' . implode(', ', $setClauses) . ' WHERE id = :id';
        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->bindValue('role_id', $roleId, PDO::PARAM_INT);
        $stmt->bindValue('name', $name, PDO::PARAM_STR);
        $stmt->bindValue('email', $email, PDO::PARAM_STR);
        $stmt->bindValue('avatar_path', $avatarPath, $avatarPath === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue('bio', $bio, PDO::PARAM_STR);
        $stmt->bindValue('is_active', $isActive, PDO::PARAM_BOOL);
        if ($passwordHash !== null) {
            $stmt->bindValue('password_hash', $passwordHash, PDO::PARAM_STR);
        }
        $stmt->execute();

        if ($stmt->rowCount() === 0 && $this->findById($id) === null) {
            return null;
        }

        return $this->findById($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->database->connection()->prepare('DELETE FROM users WHERE id = :id');
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function countPostsByUserId(int $userId): int
    {
        $stmt = $this->database->connection()->prepare('SELECT COUNT(*) FROM posts WHERE author_id = :user_id');
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function countActiveUsersWithAllPermissions(
        array $permissionSlugs,
        ?int $excludeUserId = null,
        ?int $excludeRoleId = null,
    ): int {
        $conditions = ['u.is_active = TRUE'];
        $params = [];

        foreach (array_values($permissionSlugs) as $index => $slug) {
            $paramKey = 'perm_' . $index;
            $conditions[] = sprintf(
                'EXISTS (SELECT 1 FROM role_permissions rp JOIN permissions p ON p.id = rp.permission_id WHERE rp.role_id = u.role_id AND p.slug = :%s)',
                $paramKey
            );
            $params[$paramKey] = $slug;
        }

        if ($excludeUserId !== null) {
            $conditions[] = 'u.id <> :exclude_id';
        }

        if ($excludeRoleId !== null) {
            $conditions[] = 'u.role_id <> :exclude_role_id';
        }

        $sql = 'SELECT COUNT(*) FROM users u WHERE ' . implode(' AND ', $conditions);
        $stmt = $this->database->connection()->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }

        if ($excludeUserId !== null) {
            $stmt->bindValue('exclude_id', $excludeUserId, PDO::PARAM_INT);
        }

        if ($excludeRoleId !== null) {
            $stmt->bindValue('exclude_role_id', $excludeRoleId, PDO::PARAM_INT);
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array{0: string, 1: array<string, int|bool|string>}
     */
    private function buildAdminFilter(?string $query, ?int $roleId, ?bool $isActive): array
    {
        $conditions = [];
        $params = [];

        if ($roleId !== null) {
            $conditions[] = 'u.role_id = :role_id';
            $params['role_id'] = $roleId;
        }

        if ($isActive !== null) {
            $conditions[] = 'u.is_active = :is_active';
            $params['is_active'] = $isActive;
        }

        if ($query !== null && trim($query) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($query));
            $pattern = '%' . $escaped . '%';
            $conditions[] = "(u.name ILIKE :q_name ESCAPE '\\' OR u.email ILIKE :q_email ESCAPE '\\')";
            $params['q_name'] = $pattern;
            $params['q_email'] = $pattern;
        }

        return [implode(' AND ', $conditions), $params];
    }

    /**
     * @param array<string, int|bool|string> $params
     */
    private function bindFilterParams(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $key => $value) {
            if (is_bool($value)) {
                $stmt->bindValue($key, $value, PDO::PARAM_BOOL);
            } elseif (is_int($value)) {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            }
        }
    }
}
