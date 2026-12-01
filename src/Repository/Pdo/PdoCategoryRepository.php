<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Core\Database;
use App\Domain\Entity\Category;
use App\Repository\Contract\CategoryRepositoryInterface;
use PDO;

final class PdoCategoryRepository implements CategoryRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function findAll(): array
    {
        $rows = $this->database->fetchAll(
            'SELECT id, slug, name, description, created_at FROM categories ORDER BY name ASC'
        );

        return array_map(static fn (array $row): Category => Category::fromRow($row), $rows);
    }

    public function findAllWithPublishedCount(): array
    {
        $sql = <<<'SQL'
            SELECT c.id, c.slug, c.name, c.description, c.created_at, COUNT(p.id) AS post_count
            FROM categories c
            LEFT JOIN posts p ON p.category_id = c.id AND p.status = 'published'
            GROUP BY c.id
            ORDER BY c.name ASC
            SQL;

        $rows = $this->database->fetchAll($sql);

        return array_map(
            static fn (array $row): array => [
                'category' => Category::fromRow($row),
                'postCount' => (int) $row['post_count'],
            ],
            $rows
        );
    }

    public function findAllWithTotalPostCount(): array
    {
        $sql = <<<'SQL'
            SELECT c.id, c.slug, c.name, c.description, c.created_at, COUNT(p.id) AS post_count
            FROM categories c
            LEFT JOIN posts p ON p.category_id = c.id
            GROUP BY c.id
            ORDER BY c.name ASC
            SQL;

        $rows = $this->database->fetchAll($sql);

        return array_map(
            static fn (array $row): array => [
                'category' => Category::fromRow($row),
                'postCount' => (int) $row['post_count'],
            ],
            $rows
        );
    }

    public function findBySlug(string $slug): ?Category
    {
        $row = $this->database->fetchOne(
            'SELECT id, slug, name, description, created_at FROM categories WHERE slug = :slug LIMIT 1',
            ['slug' => $slug]
        );

        return $row !== null ? Category::fromRow($row) : null;
    }

    public function findById(int $id): ?Category
    {
        $stmt = $this->database->connection()->prepare(
            'SELECT id, slug, name, description, created_at FROM categories WHERE id = :id LIMIT 1'
        );
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();

        return is_array($row) ? Category::fromRow($row) : null;
    }

    public function countAll(): int
    {
        return (int) $this->database->fetchColumn('SELECT COUNT(*) FROM categories');
    }

    public function countPostsByCategoryId(int $categoryId): int
    {
        $stmt = $this->database->connection()->prepare(
            'SELECT COUNT(*) FROM posts WHERE category_id = :category_id'
        );
        $stmt->bindValue('category_id', $categoryId, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function slugExists(string $slug, ?int $excludeCategoryId = null): bool
    {
        if ($excludeCategoryId !== null) {
            $stmt = $this->database->connection()->prepare(
                'SELECT 1 FROM categories WHERE slug = :slug AND id <> :exclude_id LIMIT 1'
            );
            $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
            $stmt->bindValue('exclude_id', $excludeCategoryId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchColumn() !== false;
        }

        $stmt = $this->database->connection()->prepare('SELECT 1 FROM categories WHERE slug = :slug LIMIT 1');
        $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    public function create(string $slug, string $name, string $description): Category
    {
        $sql = <<<'SQL'
            INSERT INTO categories (slug, name, description)
            VALUES (:slug, :name, :description)
            RETURNING id, slug, name, description, created_at
            SQL;

        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
        $stmt->bindValue('name', $name, PDO::PARAM_STR);
        $stmt->bindValue('description', $description, PDO::PARAM_STR);
        $stmt->execute();

        /** @var array<string, mixed> $row */
        $row = $stmt->fetch();

        return Category::fromRow($row);
    }

    public function update(int $id, string $slug, string $name, string $description): ?Category
    {
        $sql = <<<'SQL'
            UPDATE categories
            SET slug = :slug, name = :name, description = :description
            WHERE id = :id
            RETURNING id, slug, name, description, created_at
            SQL;

        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
        $stmt->bindValue('name', $name, PDO::PARAM_STR);
        $stmt->bindValue('description', $description, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();

        return is_array($row) ? Category::fromRow($row) : null;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->database->connection()->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}
