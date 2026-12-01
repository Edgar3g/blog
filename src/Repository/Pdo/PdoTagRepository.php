<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Core\Database;
use App\Domain\Entity\Tag;
use App\Repository\Contract\TagRepositoryInterface;
use PDO;

final class PdoTagRepository implements TagRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function findAll(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT id, slug, name, created_at FROM tags ORDER BY name ASC'
        );

        return array_map(static fn (array $row): Tag => Tag::fromRow($row), $rows);
    }

    public function findAllWithPublishedCount(): array
    {
        $sql = <<<'SQL'
            SELECT t.id, t.slug, t.name, t.created_at, COUNT(p.id) AS post_count
            FROM tags t
            LEFT JOIN post_tags pt ON pt.tag_id = t.id
            LEFT JOIN posts p ON p.id = pt.post_id AND p.status = 'published'
            GROUP BY t.id
            ORDER BY t.name ASC
            SQL;

        $rows = $this->database->fetchAll($sql);

        return array_map(
            static fn (array $row): array => [
                'tag' => Tag::fromRow($row),
                'postCount' => (int) $row['post_count'],
            ],
            $rows
        );
    }

    public function findAllWithTotalPostCount(): array
    {
        $sql = <<<'SQL'
            SELECT t.id, t.slug, t.name, t.created_at, COUNT(pt.post_id) AS post_count
            FROM tags t
            LEFT JOIN post_tags pt ON pt.tag_id = t.id
            GROUP BY t.id
            ORDER BY t.name ASC
            SQL;

        $rows = $this->database->fetchAll($sql);

        return array_map(
            static fn (array $row): array => [
                'tag' => Tag::fromRow($row),
                'postCount' => (int) $row['post_count'],
            ],
            $rows
        );
    }

    public function findBySlug(string $slug): ?Tag
    {
        $row = $this->database->fetchOne(
            'SELECT id, slug, name, created_at FROM tags WHERE slug = :slug LIMIT 1',
            ['slug' => $slug]
        );

        return $row !== null ? Tag::fromRow($row) : null;
    }

    public function findById(int $id): ?Tag
    {
        $stmt = $this->database->connection()->prepare(
            'SELECT id, slug, name, created_at FROM tags WHERE id = :id LIMIT 1'
        );
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();

        return is_array($row) ? Tag::fromRow($row) : null;
    }

    public function findByPostId(int $postId): array
    {
        $sql = <<<'SQL'
            SELECT t.id, t.slug, t.name, t.created_at
            FROM tags t
            JOIN post_tags pt ON pt.tag_id = t.id
            WHERE pt.post_id = :post_id
            ORDER BY t.name ASC
            SQL;

        $rows = $this->database->fetchAll($sql, ['post_id' => $postId]);

        return array_map(static fn (array $row): Tag => Tag::fromRow($row), $rows);
    }

    public function slugExists(string $slug, ?int $excludeTagId = null): bool
    {
        if ($excludeTagId !== null) {
            $stmt = $this->database->connection()->prepare(
                'SELECT 1 FROM tags WHERE slug = :slug AND id <> :exclude_id LIMIT 1'
            );
            $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
            $stmt->bindValue('exclude_id', $excludeTagId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchColumn() !== false;
        }

        $stmt = $this->database->connection()->prepare('SELECT 1 FROM tags WHERE slug = :slug LIMIT 1');
        $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    public function create(string $slug, string $name): Tag
    {
        $sql = <<<'SQL'
            INSERT INTO tags (slug, name)
            VALUES (:slug, :name)
            RETURNING id, slug, name, created_at
            SQL;

        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
        $stmt->bindValue('name', $name, PDO::PARAM_STR);
        $stmt->execute();

        /** @var array<string, mixed> $row */
        $row = $stmt->fetch();

        return Tag::fromRow($row);
    }

    public function update(int $id, string $slug, string $name): ?Tag
    {
        $sql = <<<'SQL'
            UPDATE tags
            SET slug = :slug, name = :name
            WHERE id = :id
            RETURNING id, slug, name, created_at
            SQL;

        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
        $stmt->bindValue('name', $name, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();

        return is_array($row) ? Tag::fromRow($row) : null;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->database->connection()->prepare('DELETE FROM tags WHERE id = :id');
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}
