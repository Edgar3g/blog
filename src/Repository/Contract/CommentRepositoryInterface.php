<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Entity\Comment;
use App\Domain\Enum\CommentStatus;

interface CommentRepositoryInterface
{
    /**
     * @return list<Comment>
     */
    public function findApprovedByPostId(int $postId): array;

    public function countApprovedByPostId(int $postId): int;

    public function create(
        int $postId,
        ?int $userId,
        string $authorName,
        string $authorEmail,
        string $body,
        CommentStatus $status,
    ): Comment;

    public function countByStatus(CommentStatus $status): int;

    public function countAll(): int;

    /**
     * @return list<Comment>
     */
    public function findForAdmin(
        ?CommentStatus $status = null,
        ?string $query = null,
        int $limit = 20,
        int $offset = 0,
    ): array;

    public function countForAdmin(?CommentStatus $status = null, ?string $query = null): int;

    public function findById(int $id): ?Comment;

    public function updateStatus(int $id, CommentStatus $status): bool;

    public function delete(int $id): bool;
}
