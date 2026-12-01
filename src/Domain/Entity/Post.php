<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Enum\Locale;
use App\Domain\Enum\PostStatus;
use DateTimeImmutable;

final readonly class Post
{
    /**
     * @param list<Tag> $tags
     */
    public function __construct(
        public int $id,
        public int $authorId,
        public int $categoryId,
        public string $slug,
        public string $title,
        public string $excerpt,
        public string $content,
        public ?string $coverImagePath,
        public Locale $locale,
        public PostStatus $status,
        public bool $isFeatured,
        public ?DateTimeImmutable $publishedAt,
        public DateTimeImmutable $createdAt,
        public DateTimeImmutable $updatedAt,
        public ?string $authorName = null,
        public ?string $authorAvatarPath = null,
        public string $authorBio = '',
        public ?string $categoryName = null,
        public ?string $categorySlug = null,
        public array $tags = [],
    ) {
    }

    /**
     * @param array<string, mixed> $row
     * @param list<Tag> $tags
     */
    public static function fromRow(array $row, array $tags = []): self
    {
        return new self(
            id: (int) $row['id'],
            authorId: (int) $row['author_id'],
            categoryId: (int) $row['category_id'],
            slug: (string) $row['slug'],
            title: (string) $row['title'],
            excerpt: (string) $row['excerpt'],
            content: (string) $row['content'],
            coverImagePath: isset($row['cover_image_path']) && $row['cover_image_path'] !== ''
                ? (string) $row['cover_image_path']
                : null,
            locale: Locale::tryFromInput((string) ($row['locale'] ?? 'en')) ?? Locale::En,
            status: PostStatus::tryFromInput((string) ($row['status'] ?? 'draft')) ?? PostStatus::Draft,
            isFeatured: filter_var($row['is_featured'] ?? false, FILTER_VALIDATE_BOOL),
            publishedAt: isset($row['published_at']) && $row['published_at'] !== ''
                ? new DateTimeImmutable((string) $row['published_at'])
                : null,
            createdAt: new DateTimeImmutable((string) $row['created_at']),
            updatedAt: new DateTimeImmutable((string) $row['updated_at']),
            authorName: isset($row['author_name']) && $row['author_name'] !== ''
                ? (string) $row['author_name']
                : null,
            authorAvatarPath: isset($row['author_avatar_path']) && $row['author_avatar_path'] !== ''
                ? (string) $row['author_avatar_path']
                : null,
            authorBio: (string) ($row['author_bio'] ?? ''),
            categoryName: isset($row['category_name']) && $row['category_name'] !== ''
                ? (string) $row['category_name']
                : null,
            categorySlug: isset($row['category_slug']) && $row['category_slug'] !== ''
                ? (string) $row['category_slug']
                : null,
            tags: $tags,
        );
    }

    /**
     * @param list<Tag> $tags
     */
    public function withTags(array $tags): self
    {
        return new self(
            id: $this->id,
            authorId: $this->authorId,
            categoryId: $this->categoryId,
            slug: $this->slug,
            title: $this->title,
            excerpt: $this->excerpt,
            content: $this->content,
            coverImagePath: $this->coverImagePath,
            locale: $this->locale,
            status: $this->status,
            isFeatured: $this->isFeatured,
            publishedAt: $this->publishedAt,
            createdAt: $this->createdAt,
            updatedAt: $this->updatedAt,
            authorName: $this->authorName,
            authorAvatarPath: $this->authorAvatarPath,
            authorBio: $this->authorBio,
            categoryName: $this->categoryName,
            categorySlug: $this->categorySlug,
            tags: $tags,
        );
    }
}
