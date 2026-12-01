<?php

declare(strict_types=1);

namespace App\Repository\Pdo;

use App\Core\Database;
use App\Domain\Entity\Comment;
use App\Domain\Enum\CommentStatus;
use App\Repository\Contract\CommentRepositoryInterface;
use PDO;

final class PdoCommentRepository implements CommentRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function findApprovedByPostId(int $postId): array
    {
        $sql = <<<'SQL'
            SELECT id, post_id, user_id, author_name, author_email, body, status, created_at
            FROM comments
            WHERE post_id = :post_id AND status = 'approved'
            ORDER BY created_at ASC, id ASC
            SQL;

        $rows = $this->database->fetchAll($sql, ['post_id' => $postId]);

        return array_map(static fn (array $row): Comment => Comment::fromRow($row), $rows);
    }

    public function countApprovedByPostId(int $postId): int
    {
        $count = $this->database->fetchColumn(
            "SELECT COUNT(*) FROM comments WHERE post_id = :post_id AND status = 'approved'",
            ['post_id' => $postId]
        );

        return (int) $count;
    }

    public function create(
        int $postId,
        ?int $userId,
        string $authorName,
        string $authorEmail,
        string $body,
        CommentStatus $status,
    ): Comment {
        $sql = <<<'SQL'
            INSERT INTO comments (post_id, user_id, author_name, author_email, body, status)
            VALUES (:post_id, :user_id, :author_name, :author_email, :body, :status)
            RETURNING id, post_id, user_id, author_name, author_email, body, status, created_at
            SQL;

        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('post_id', $postId, PDO::PARAM_INT);
        $stmt->bindValue('user_id', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue('author_name', $authorName, PDO::PARAM_STR);
        $stmt->bindValue('author_email', $authorEmail, PDO::PARAM_STR);
        $stmt->bindValue('body', $body, PDO::PARAM_STR);
        $stmt->bindValue('status', $status->value, PDO::PARAM_STR);
        $stmt->execute();

        /** @var array<string, mixed> $row */
        $row = $stmt->fetch();

        return Comment::fromRow($row);
    }

    public function countByStatus(CommentStatus $status): int
    {
        $stmt = $this->database->connection()->prepare('SELECT COUNT(*) FROM comments WHERE status = :status');
        $stmt->bindValue('status', $status->value, PDO::PARAM_STR);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function countAll(): int
    {
        return (int) $this->database->fetchColumn('SELECT COUNT(*) FROM comments');
    }

    public function findForAdmin(
        ?CommentStatus $status = null,
        ?string $query = null,
        int $limit = 20,
        int $offset = 0,
    ): array {
        [$whereSql, $params] = $this->buildAdminFilter($status, $query);
        $params['limit'] = max(1, $limit);
        $params['offset'] = max(0, $offset);

        $sql = <<<'SQL'
            SELECT c.id, c.post_id, c.user_id, c.author_name, c.author_email, c.body, c.status, c.created_at,
                   p.title AS post_title, p.slug AS post_slug, p.status AS post_status
            FROM comments c
            JOIN posts p ON p.id = c.post_id
            SQL
            . ($whereSql !== '' ? ' WHERE ' . $whereSql : '')
            . " ORDER BY CASE c.status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END ASC, c.created_at DESC, c.id DESC"
            . ' LIMIT CAST(:limit AS BIGINT) OFFSET CAST(:offset AS BIGINT)';

        $rows = $this->database->fetchAll($sql, $params);

        return array_map(static fn (array $row): Comment => Comment::fromRow($row), $rows);
    }

    public function countForAdmin(?CommentStatus $status = null, ?string $query = null): int
    {
        [$whereSql, $params] = $this->buildAdminFilter($status, $query);

        $sql = 'SELECT COUNT(*) FROM comments c JOIN posts p ON p.id = c.post_id'
            . ($whereSql !== '' ? ' WHERE ' . $whereSql : '');

        return (int) $this->database->fetchColumn($sql, $params);
    }

    public function findById(int $id): ?Comment
    {
        $sql = <<<'SQL'
            SELECT c.id, c.post_id, c.user_id, c.author_name, c.author_email, c.body, c.status, c.created_at,
                   p.title AS post_title, p.slug AS post_slug, p.status AS post_status
            FROM comments c
            JOIN posts p ON p.id = c.post_id
            WHERE c.id = :id
            LIMIT 1
            SQL;

        $stmt = $this->database->connection()->prepare($sql);
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();

        return is_array($row) ? Comment::fromRow($row) : null;
    }

    public function updateStatus(int $id, CommentStatus $status): bool
    {
        $stmt = $this->database->connection()->prepare(
            'UPDATE comments SET status = :status WHERE id = :id'
        );
        $stmt->bindValue('status', $status->value, PDO::PARAM_STR);
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->database->connection()->prepare('DELETE FROM comments WHERE id = :id');
        $stmt->bindValue('id', $id, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * @return array{0: string, 1: array<string, string>}
     */
    private function buildAdminFilter(?CommentStatus $status, ?string $query): array
    {
        $conditions = [];
        $params = [];

        if ($status !== null) {
            $conditions[] = 'c.status = :status';
            $params['status'] = $status->value;
        }

        if ($query !== null && trim($query) !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($query));
            $pattern = '%' . $escaped . '%';
            $conditions[] = "(c.author_name ILIKE :q_author ESCAPE '\\' OR c.author_email ILIKE :q_email ESCAPE '\\' OR c.body ILIKE :q_body ESCAPE '\\' OR p.title ILIKE :q_post_title ESCAPE '\\')";
            $params['q_author'] = $pattern;
            $params['q_email'] = $pattern;
            $params['q_body'] = $pattern;
            $params['q_post_title'] = $pattern;
        }

        return [implode(' AND ', $conditions), $params];
    }
}
