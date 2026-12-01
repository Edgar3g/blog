<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Slugger;
use App\Domain\Entity\Category;
use App\Repository\Contract\CategoryRepositoryInterface;
use PDOException;

final class CategoryService
{
    public function __construct(private readonly CategoryRepositoryInterface $categories)
    {
    }

    /**
     * @return list<Category>
     */
    public function all(): array
    {
        return $this->categories->findAll();
    }

    /**
     * @return list<array{category: Category, postCount: int}>
     */
    public function allWithPublishedCount(): array
    {
        return $this->categories->findAllWithPublishedCount();
    }

    /**
     * @return list<array{category: Category, postCount: int}>
     */
    public function allWithTotalPostCount(): array
    {
        return $this->categories->findAllWithTotalPostCount();
    }

    public function findBySlug(string $slug): ?Category
    {
        return $this->categories->findBySlug($slug);
    }

    public function findById(int $id): ?Category
    {
        return $this->categories->findById($id);
    }

    public function countAll(): int
    {
        return $this->categories->countAll();
    }

    /**
     * @param array<string, mixed> $input
     * @return array{category: ?Category, errors: array<string, string>}
     */
    public function create(array $input): array
    {
        $normalized = $this->validateAndNormalize($input, null);
        if ($normalized['errors'] !== []) {
            return ['category' => null, 'errors' => $normalized['errors']];
        }

        $category = $this->categories->create(
            slug: $normalized['slug'],
            name: $normalized['name'],
            description: $normalized['description'],
        );

        return ['category' => $category, 'errors' => []];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{category: ?Category, errors: array<string, string>}
     */
    public function update(Category $existing, array $input): array
    {
        $normalized = $this->validateAndNormalize($input, $existing->id);
        if ($normalized['errors'] !== []) {
            return ['category' => null, 'errors' => $normalized['errors']];
        }

        $category = $this->categories->update(
            id: $existing->id,
            slug: $normalized['slug'],
            name: $normalized['name'],
            description: $normalized['description'],
        );

        return ['category' => $category, 'errors' => []];
    }

    /**
     * @return array{deleted: bool, errorKey: ?string}
     */
    public function delete(int $id): array
    {
        if ($this->categories->countPostsByCategoryId($id) > 0) {
            return [
                'deleted' => false,
                'errorKey' => 'admin.categories.delete_blocked_hint',
            ];
        }

        try {
            $deleted = $this->categories->delete($id);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23503') {
                return [
                    'deleted' => false,
                    'errorKey' => 'admin.categories.delete_blocked_hint',
                ];
            }
            throw $exception;
        }

        return ['deleted' => $deleted, 'errorKey' => null];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{name: string, slug: string, description: string, errors: array<string, string>}
     */
    private function validateAndNormalize(array $input, ?int $excludeId): array
    {
        $errors = [];

        $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
        if ($name === '' || mb_strlen($name) > 120) {
            $errors['name'] = 'admin.categories.error_name_required';
        }

        $description = is_string($input['description'] ?? null) ? trim($input['description']) : '';
        if (mb_strlen($description) > 1000) {
            $description = mb_substr($description, 0, 1000);
        }

        $rawSlug = is_string($input['slug'] ?? null) ? strtolower(trim($input['slug'])) : '';
        $slug = '';
        if ($rawSlug === '') {
            $base = Slugger::slugify($name, 120, 'category');
            $slug = Slugger::makeUnique(
                $base,
                fn (string $candidate): bool => $this->categories->slugExists($candidate, $excludeId),
                120
            );
        } elseif (!Slugger::isValid($rawSlug, 120)) {
            $errors['slug'] = 'admin.categories.error_slug_invalid';
        } elseif ($this->categories->slugExists($rawSlug, $excludeId)) {
            $errors['slug'] = 'admin.categories.error_slug_taken';
        } else {
            $slug = $rawSlug;
        }

        return [
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'errors' => $errors,
        ];
    }
}
