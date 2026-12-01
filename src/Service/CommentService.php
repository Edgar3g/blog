<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Dto\PaginatedComments;
use App\Domain\Entity\Comment;
use App\Domain\Entity\Post;
use App\Domain\Enum\CommentStatus;
use App\Repository\Contract\CommentRepositoryInterface;

final class CommentService
{
    private const int ADMIN_PER_PAGE = 20;

    public function __construct(
        private readonly CommentRepositoryInterface $comments,
        private readonly SettingService $settings,
    ) {
    }

    /**
     * @return list<Comment>
     */
    public function approvedForPost(int $postId): array
    {
        return $this->comments->findApprovedByPostId($postId);
    }

    public function countApprovedForPost(int $postId): int
    {
        return $this->comments->countApprovedByPostId($postId);
    }

    public function countByStatus(CommentStatus $status): int
    {
        return $this->comments->countByStatus($status);
    }

    public function countAll(): int
    {
        return $this->comments->countAll();
    }

    public function listForAdmin(?CommentStatus $status = null, ?string $query = null, int $page = 1): PaginatedComments
    {
        $perPage = self::ADMIN_PER_PAGE;
        $maxSafePage = max(1, intdiv(PHP_INT_MAX - 1, $perPage));
        $page = max(1, min($page, $maxSafePage));
        $normalizedQuery = ($query !== null && trim($query) !== '')
            ? mb_substr(trim($query), 0, 120)
            : null;

        $total = $this->comments->countForAdmin($status, $normalizedQuery);
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;
        $items = $total > 0
            ? $this->comments->findForAdmin($status, $normalizedQuery, $perPage, $offset)
            : [];

        return new PaginatedComments($items, $total, $page, $perPage);
    }

    public function findById(int $id): ?Comment
    {
        return $this->comments->findById($id);
    }

    public function updateStatus(int $id, CommentStatus $status): bool
    {
        return $this->comments->updateStatus($id, $status);
    }

    public function delete(int $id): bool
    {
        return $this->comments->delete($id);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{comment: ?Comment, errors: array<string, string>}
     */
    public function submit(Post $post, array $input, ?int $userId = null): array
    {
        if (!$this->settings->getBool('comments_enabled', true)) {
            return ['comment' => null, 'errors' => ['form' => 'comment.disabled']];
        }

        $rawName = $input['author_name'] ?? '';
        $rawEmail = $input['author_email'] ?? '';
        $rawBody = $input['body'] ?? '';

        $name = is_string($rawName) ? trim($rawName) : '';
        $email = is_string($rawEmail) ? trim($rawEmail) : '';
        $body = is_string($rawBody) ? trim($rawBody) : '';

        $errors = [];

        if ($name === '' || mb_strlen($name) > 150) {
            $errors['author_name'] = 'comment.error_name_required';
        }

        if ($email === '' || mb_strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['author_email'] = 'comment.error_email_invalid';
        }

        $bodyLength = mb_strlen($body);
        if ($bodyLength < 3 || $bodyLength > 2000) {
            $errors['body'] = 'comment.error_body_length';
        }

        if ($errors !== []) {
            return ['comment' => null, 'errors' => $errors];
        }

        $status = $this->settings->getBool('comments_auto_approve', false)
            ? CommentStatus::Approved
            : CommentStatus::Pending;

        $comment = $this->comments->create($post->id, $userId, $name, $email, $body, $status);

        return ['comment' => $comment, 'errors' => []];
    }
}
