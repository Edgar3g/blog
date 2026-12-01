<?php

declare(strict_types=1);

namespace App\Repository\Contract;

use App\Domain\Entity\Category;

interface CategoryRepositoryInterface
{
    /**
     * @return list<Category>
     */
    public function findAll(): array;

    /**
     * @return list<array{category: Category, postCount: int}>
     */
    public function findAllWithPublishedCount(): array;

    /**
     * @return list<array{category: Category, postCount: int}>
     */
    public function findAllWithTotalPostCount(): array;

    public function findBySlug(string $slug): ?Category;

    public function findById(int $id): ?Category;

    public function countAll(): int;

    public function countPostsByCategoryId(int $categoryId): int;

    public function slugExists(string $slug, ?int $excludeCategoryId = null): bool;

    public function create(string $slug, string $name, string $description): Category;

    public function update(int $id, string $slug, string $name, string $description): ?Category;

    public function delete(int $id): bool;
}
