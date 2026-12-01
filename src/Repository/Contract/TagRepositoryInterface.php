<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Entity\Tag;

interface TagRepositoryInterface
{
    /**
     * @return list<Tag>
     */
    public function findAll(): array;

    /**
     * @return list<array{tag: Tag, postCount: int}>
     */
    public function findAllWithPublishedCount(): array;

    /**
     * @return list<array{tag: Tag, postCount: int}>
     */
    public function findAllWithTotalPostCount(): array;

    public function findBySlug(string $slug): ?Tag;

    public function findById(int $id): ?Tag;

    /**
     * @return list<Tag>
     */
    public function findByPostId(int $postId): array;

    public function slugExists(string $slug, ?int $excludeTagId = null): bool;

    public function create(string $slug, string $name): Tag;

    public function update(int $id, string $slug, string $name): ?Tag;

    public function delete(int $id): bool;
}
