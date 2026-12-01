<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Entity\Post;
use App\Domain\Entity\User;
use App\Domain\Enum\Locale;
use App\Domain\Enum\PostStatus;
use DateTimeImmutable;

interface PostRepositoryInterface
{
    /**
     * @return list<Post>
     */
    public function findPublished(
        ?string $query = null,
        ?int $categoryId = null,
        ?int $tagId = null,
        ?int $authorId = null,
        int $limit = 9,
        int $offset = 0,
    ): array;

    public function countPublished(
        ?string $query = null,
        ?int $categoryId = null,
        ?int $tagId = null,
        ?int $authorId = null,
    ): int;

    public function findPublishedBySlug(string $slug): ?Post;

    /**
     * @return list<Post>
     */
    public function findRelated(int $postId, int $categoryId, int $limit = 3): array;

    public function findAuthorById(int $authorId): ?User;

    public function countAll(): int;

    public function countByStatus(PostStatus $status): int;

    /**
     * @return list<Post>
     */
    public function findRecent(int $limit = 5): array;

    /**
     * @return list<Post>
     */
    public function findForAdmin(
        ?string $query = null,
        ?PostStatus $status = null,
        ?int $categoryId = null,
        ?Locale $locale = null,
        int $limit = 15,
        int $offset = 0,
    ): array;

    public function countForAdmin(
        ?string $query = null,
        ?PostStatus $status = null,
        ?int $categoryId = null,
        ?Locale $locale = null,
    ): int;

    public function findById(int $id): ?Post;

    public function slugExists(string $slug, ?int $excludePostId = null): bool;

    /**
     * @param list<int> $tagIds
     */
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
    ): Post;

    /**
     * @param list<int> $tagIds
     */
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
    ): ?Post;

    public function delete(int $id): bool;
}
