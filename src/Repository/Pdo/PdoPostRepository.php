<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Core\Database;
use App\Domain\Entity\Post;
use App\Domain\Entity\Tag;
use App\Domain\Entity\User;
use App\Domain\Enum\Locale;
use App\Domain\Enum\PostStatus;
use App\Repository\Contract\PostRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class PdoPostRepository implements PostRepositoryInterface
{
    private const string BASE_SELECT = <<<'SQL'
        SELECT p.id, p.author_id, p.category_id, p.slug, p.title, p.excerpt, p.content,
               p.cover_image_path, p.locale, p.status, p.is_featured, p.published_at,
               p.created_at, p.updated_at,
               u.name AS author_name, u.avatar_path AS author_avatar_path, u.bio AS author_bio,
               c.name AS category_name, c.slug AS category_slug
        FROM posts p
        JOIN users u ON u.id = p.author_id
        JOIN categories c ON c.id = p.category_id
        SQL;

    public function __construct(private readonly Database $database)
    {
    }

    public function findPublished(
        ?string $query = null,
        ?int $categoryId = null,
        ?int $tagId = null,
        ?int $authorId = null,
        int $limit = 9,
        int $offset = 0,
    ): array {
        [$whereSql, $params] = $this->buildPublishedFilter($query, $categoryId, $tagId, $authorId);
        $params['limit'] = max(1, $limit);
        $params['offset'] = max(0, $offset);

        $sql = self::BASE_SELECT
            . ' WHERE ' . $whereSql
            . ' ORDER BY p.is_featured DESC, p.published_at DESC NULLS LAST, p.id DESC'
            . ' LIMIT CAST(:limit AS BIGINT) OFFSET CAST(:offset AS BIGINT)';

        $rows = $this->database->fetchAll($sql, $params);

        return $this->hydratePosts($rows);
    }

    public function countPublished(
        ?string $query = null,
        ?int $categoryId = null,
        ?int $tagId = null,
        ?int $authorId = null,
    ): int {
        [$whereSql, $params] = $this->buildPublishedFilter($query, $categoryId, $tagId, $authorId);

        $sql = 'SELECT COUNT(*) FROM posts p'
            . ' JOIN users u ON u.id = p.author_id'
            . ' JOIN categories c ON c.id = p.category_id'
            . ' WHERE ' . $whereSql;

        return (int) $this->database->fetchColumn($sql, $params);
    }

    public function findPublishedBySlug(string $slug): ?Post
    {
        $sql = self::BASE_SELECT
            . " WHERE p.slug = :slug AND p.status = 'published'"
            . ' LIMIT 1';

        $row = $this->database->fetchOne($sql, ['slug' => $slug]);
        if ($row === null) {
            return null;
        }

        $hydrated = $this->hydratePosts([$row]);

        return $hydrated[0] ?? null;
    }

    public function findRelated(int $postId, int $categoryId, int $limit = 3): array
    {
        $sql = self::BASE_SELECT
            . " WHERE p.status = 'published' AND p.id <> :post_id"
            . ' ORDER BY CASE'
            . ' WHEN p.category_id = :category_id THEN 0'
            . ' WHEN EXISTS ('
            . ' SELECT 1 FROM post_tags pt1'
            . ' JOIN post_tags pt2 ON pt2.tag_id = pt1.tag_id'
            . ' WHERE pt1.post_id = p.id AND pt2.post_id = :post_id_tags'
            . ' ) THEN 1'
            . ' ELSE 2'
            . ' END ASC, p.published_at DESC NULLS LAST, p.id DESC'
            . ' LIMIT CAST(:limit AS BIGINT)';

        $rows = $this->database->fetchAll($sql, [
            'post_id' => $postId,
            'category_id' => $categoryId,
            'post_id_tags' => $postId,
            'limit' => max(1, $limit),
        ]);

        return $this->hydratePosts($rows);
    }

    public function findAuthorById(int $authorId): ?User
    {
        $sql = <<<'SQL'
            SELECT u.*, r.slug AS role_slug, r.name AS role_name
            FROM users u
            JOIN roles r ON r.id = u.role_id
            WHERE u.id = :id AND u.is_active = TRUE
            LIMIT 1
            SQL;

        $row = $this->database->fetchOne($sql, ['id' => $authorId]);

        return $row !== null ? User::fromRow($row) : null;
    }

    public function countAll(): int
    {
        return (int) $this->database->fetchColumn('SELECT COUNT(*) FROM posts');
    }

    public function countByStatus(PostStatus $status): int
    {
        $stmt = $this->database->connection()->prepare('SELECT COUNT(*) FROM posts WHERE status = :status');
        $stmt->bindValue('status', $status->value, PDO::PARAM_STR);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function findRecent(int $limit = 5): array
    {
        $sql = self::BASE_SELECT
            . ' ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC'
            . ' LIMIT :limit';

        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        /** @var list<array<string, mixed>> $rows */
        $rows = $stmt->fetchAll();

        return $this->hydratePosts($rows);
    }

    public function findForAdmin(
        ?string $query = null,
        ?PostStatus $status = null,
        ?int $categoryId = null,
        ?Locale $locale = null,
        int $limit = 15,
        int $offset = 0,
    ): array {
        [$whereSql, $params] = $this->buildAdminFilter($query, $status, $categoryId, $locale);
        $params['limit'] = max(1, $limit);
        $params['offset'] = max(0, $offset);

        $sql = self::BASE_SELECT
            . ($whereSql !== '' ? ' WHERE ' . $whereSql : '')
            . ' ORDER BY p.updated_at DESC, p.id DESC'
            . ' LIMIT CAST(:limit AS BIGINT) OFFSET CAST(:offset AS BIGINT)';

        $rows = $this->database->fetchAll($sql, $params);

        return $this->hydratePosts($rows);
    }

    public function countForAdmin(
        ?string $query = null,
        ?PostStatus $status = null,
        ?int $categoryId = null,
        ?Locale $locale = null,
    ): int {
        [$whereSql, $params] = $this->buildAdminFilter($query, $status, $categoryId, $locale);

        $sql = 'SELECT COUNT(*) FROM posts p'
            . ' JOIN users u ON u.id = p.author_id'
            . ' JOIN categories c ON c.id = p.category_id'
            . ($whereSql !== '' ? ' WHERE ' . $whereSql : '');

        return (int) $this->database->fetchColumn($sql, $params);
    }

    public function findById(int $id): ?Post
    {
        $sql = self::BASE_SELECT . ' WHERE p.id = :id LIMIT 1';
        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }

        $hydrated = $this->hydratePosts([$row]);

        return $hydrated[0] ?? null;
    }

    public function slugExists(string $slug, ?int $excludePostId = null): bool
    {
        if ($excludePostId !== null) {
            $stmt = $this->database->connection()->prepare(
                'SELECT 1 FROM posts WHERE slug = :slug AND id <> :exclude_id LIMIT 1'
            );
            $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
            $stmt->bindValue('exclude_id', $excludePostId, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchColumn() !== false;
        }

        $stmt = $this->database->connection()->prepare('SELECT 1 FROM posts WHERE slug = :slug LIMIT 1');
        $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchColumn() !== false;
    }

    public function create(
        int $authorId,
        int $categoryId,
        string $slug,
        string $title,
        string $excerpt,
        string $content,
        ?string $coverImagePath,
        Locale $locale,
        PostStatus $status,
        bool $isFeatured,
        ?DateTimeImmutable $publishedAt,
        array $tagIds = [],
    ): Post {
        $persist = function () use (
            $authorId,
            $categoryId,
            $slug,
            $title,
            $excerpt,
            $content,
            $coverImagePath,
            $locale,
            $status,
            $isFeatured,
            $publishedAt,
            $tagIds,
        ): Post {
            $sql = <<<'SQL'
                INSERT INTO posts (
                    author_id, category_id, slug, title, excerpt, content,
                    cover_image_path, locale, status, is_featured, published_at
                )
                VALUES (
                    :author_id, :category_id, :slug, :title, :excerpt, :content,
                    :cover_image_path, :locale, :status, :is_featured, :published_at
                )
                RETURNING id
                SQL;

            $stmt = $this->database->connection()->prepare($sql);
            $stmt->bindValue('author_id', $authorId, PDO::PARAM_INT);
            $stmt->bindValue('category_id', $categoryId, PDO::PARAM_INT);
            $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
            $stmt->bindValue('title', $title, PDO::PARAM_STR);
            $stmt->bindValue('excerpt', $excerpt, PDO::PARAM_STR);
            $stmt->bindValue('content', $content, PDO::PARAM_STR);
            $stmt->bindValue(
                'cover_image_path',
                $coverImagePath,
                $coverImagePath === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->bindValue('locale', $locale->value, PDO::PARAM_STR);
            $stmt->bindValue('status', $status->value, PDO::PARAM_STR);
            $stmt->bindValue('is_featured', $isFeatured, PDO::PARAM_BOOL);
            $publishedStr = $publishedAt?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:sP');
            $stmt->bindValue(
                'published_at',
                $publishedStr,
                $publishedStr === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->execute();

            $postId = (int) $stmt->fetchColumn();
            $this->syncTags($postId, $tagIds);

            return $this->findById($postId) ?? throw new \RuntimeException('Created post could not be reloaded.');
        };

        if ($this->database->inTransaction()) {
            return $persist();
        }

        /** @var Post */
        return $this->database->transaction($persist);
    }

    public function update(
        int $id,
        int $categoryId,
        string $slug,
        string $title,
        string $excerpt,
        string $content,
        ?string $coverImagePath,
        Locale $locale,
        PostStatus $status,
        bool $isFeatured,
        ?DateTimeImmutable $publishedAt,
        array $tagIds = [],
    ): ?Post {
        $persist = function () use (
            $id,
            $categoryId,
            $slug,
            $title,
            $excerpt,
            $content,
            $coverImagePath,
            $locale,
            $status,
            $isFeatured,
            $publishedAt,
            $tagIds,
        ): ?Post {
            $sql = <<<'SQL'
                UPDATE posts
                SET category_id = :category_id,
                    slug = :slug,
                    title = :title,
                    excerpt = :excerpt,
                    content = :content,
                    cover_image_path = :cover_image_path,
                    locale = :locale,
                    status = :status,
                    is_featured = :is_featured,
                    published_at = :published_at,
                    updated_at = NOW()
                WHERE id = :id
                SQL;

            $stmt = $this->database->connection()->prepare($sql);
            $stmt->bindValue('id', $id, PDO::PARAM_INT);
            $stmt->bindValue('category_id', $categoryId, PDO::PARAM_INT);
            $stmt->bindValue('slug', $slug, PDO::PARAM_STR);
            $stmt->bindValue('title', $title, PDO::PARAM_STR);
            $stmt->bindValue('excerpt', $excerpt, PDO::PARAM_STR);
            $stmt->bindValue('content', $content, PDO::PARAM_STR);
            $stmt->bindValue(
                'cover_image_path',
                $coverImagePath,
                $coverImagePath === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->bindValue('locale', $locale->value, PDO::PARAM_STR);
            $stmt->bindValue('status', $status->value, PDO::PARAM_STR);
            $stmt->bindValue('is_featured', $isFeatured, PDO::PARAM_BOOL);
            $publishedStr = $publishedAt?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:sP');
            $stmt->bindValue(
                'published_at',
                $publishedStr,
                $publishedStr === null ? PDO::PARAM_NULL : PDO::PARAM_STR
            );
            $stmt->execute();

            if ($stmt->rowCount() === 0 && $this->findById($id) === null) {
                return null;
            }

            $this->syncTags($id, $tagIds);

            return $this->findById($id);
        };

        if ($this->database->inTransaction()) {
            return $persist();
        }

        /** @var Post|null */
        return $this->database->transaction($persist);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->database->connection()->prepare('DELETE FROM posts WHERE id = :id');
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * @param list<int> $tagIds
     */
    private function syncTags(int $postId, array $tagIds): void
    {
        $deleteStmt = $this->database->connection()->prepare('DELETE FROM post_tags WHERE post_id = :post_id');
        $deleteStmt->bindValue('post_id', $postId, PDO::PARAM_INT);
        $deleteStmt->execute();

        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $tagIds),
            static fn (int $value): bool => $value > 0
        )));

        if ($cleanIds === []) {
            return;
        }

        $insertSql = <<<'SQL'
            INSERT INTO post_tags (post_id, tag_id)
            SELECT CAST(:post_id AS BIGINT), t.id
            FROM tags t
            WHERE t.id = ANY(string_to_array(:tag_ids_csv, ',')::bigint[])
            ON CONFLICT DO NOTHING
            SQL;

        $insertStmt = $this->database->connection()->prepare($insertSql);
        $insertStmt->bindValue('post_id', $postId, PDO::PARAM_INT);
        $insertStmt->bindValue('tag_ids_csv', implode(',', $cleanIds), PDO::PARAM_STR);
        $insertStmt->execute();
    }

    /**
     * @return array{0: string, 1: array<string, int|string>}
     */
    private function buildPublishedFilter(
        ?string $query,
        ?int $categoryId,
        ?int $tagId,
        ?int $authorId,
    ): array {
        $conditions = ["p.status = 'published'"];
        $params = [];

        if ($categoryId !== null) {
            $conditions[] = 'p.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        if ($authorId !== null) {
            $conditions[] = 'p.author_id = :author_id';
            $params['author_id'] = $authorId;
        }

        if ($tagId !== null) {
            $conditions[] = 'EXISTS (SELECT 1 FROM post_tags pt WHERE pt.post_id = p.id AND pt.tag_id = :tag_id)';
            $params['tag_id'] = $tagId;
        }

        if ($query !== null && trim($query) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($query));
            $pattern = '%' . $escaped . '%';
            $conditions[] = "(p.title ILIKE :q_title ESCAPE '\\' OR p.excerpt ILIKE :q_excerpt ESCAPE '\\' OR p.content ILIKE :q_content ESCAPE '\\')";
            $params['q_title'] = $pattern;
            $params['q_excerpt'] = $pattern;
            $params['q_content'] = $pattern;
        }

        return [implode(' AND ', $conditions), $params];
    }

    /**
     * @return array{0: string, 1: array<string, int|string>}
     */
    private function buildAdminFilter(
        ?string $query,
        ?PostStatus $status,
        ?int $categoryId,
        ?Locale $locale,
    ): array {
        $conditions = [];
        $params = [];

        if ($status !== null) {
            $conditions[] = 'p.status = :status';
            $params['status'] = $status->value;
        }

        if ($categoryId !== null) {
            $conditions[] = 'p.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }

        if ($locale !== null) {
            $conditions[] = 'p.locale = :locale';
            $params['locale'] = $locale->value;
        }

        if ($query !== null && trim($query) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($query));
            $pattern = '%' . $escaped . '%';
            $conditions[] = "(p.title ILIKE :q_title ESCAPE '\\' OR p.excerpt ILIKE :q_excerpt ESCAPE '\\' OR p.slug ILIKE :q_slug ESCAPE '\\')";
            $params['q_title'] = $pattern;
            $params['q_excerpt'] = $pattern;
            $params['q_slug'] = $pattern;
        }

        return [implode(' AND ', $conditions), $params];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<Post>
     */
    private function hydratePosts(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $postIds = array_map(static fn (array $row): int => (int) $row['id'], $rows);

        $tagSql = <<<'SQL'
            SELECT pt.post_id, t.id, t.slug, t.name, t.created_at
            FROM post_tags pt
            JOIN tags t ON t.id = pt.tag_id
            WHERE pt.post_id = ANY(string_to_array(:post_ids_csv, ',')::bigint[])
            ORDER BY t.name ASC
            SQL;

        $tagRows = $this->database->fetchAll($tagSql, [
            'post_ids_csv' => implode(',', $postIds),
        ]);

        /** @var array<int, list<Tag>> $tagsByPostId */
        $tagsByPostId = [];
        foreach ($tagRows as $tagRow) {
            $postId = (int) $tagRow['post_id'];
            $tagsByPostId[$postId][] = Tag::fromRow($tagRow);
        }

        $posts = [];
        foreach ($rows as $row) {
            $postId = (int) $row['id'];
            $posts[] = Post::fromRow($row, $tagsByPostId[$postId] ?? []);
        }

        return $posts;
    }
}
