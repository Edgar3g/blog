<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Enum\CommentStatus;
use DateTimeImmutable;

final readonly class Comment
{
    public function __construct(
        public int $id,
        public int $postId,
        public ?int $userId,
        public string $authorName,
        public string $authorEmail,
        public string $body,
        public CommentStatus $status,
        public DateTimeImmutable $createdAt,
        public ?string $postTitle = null,
        public ?string $postSlug = null,
        public ?string $postStatus = null,
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            postId: (int) $row['post_id'],
            userId: isset($row['user_id']) ? (int) $row['user_id'] : null,
            authorName: (string) $row['author_name'],
            authorEmail: (string) $row['author_email'],
            body: (string) $row['body'],
            status: CommentStatus::tryFromInput((string) ($row['status'] ?? 'pending')) ?? CommentStatus::Pending,
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            postTitle: isset($row['post_title']) && $row['post_title'] !== '' ? (string) $row['post_title'] : null,
            postSlug: isset($row['post_slug']) && $row['post_slug'] !== '' ? (string) $row['post_slug'] : null,
            postStatus: isset($row['post_status']) && $row['post_status'] !== '' ? (string) $row['post_status'] : null,
        );
    }
}
