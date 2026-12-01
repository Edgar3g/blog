<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Slugger;
use App\Domain\Entity\Tag;
use App\Repository\Contract\TagRepositoryInterface;

final class TagService
{
    public function __construct(private readonly TagRepositoryInterface $tags)
    {
    }

    /**
     * @return list<Tag>
     */
    public function all(): array
    {
        return $this->tags->findAll();
    }

    /**
     * @return list<array{tag: Tag, postCount: int}>
     */
    public function allWithPublishedCount(): array
    {
        return $this->tags->findAllWithPublishedCount();
    }

    /**
     * @return list<array{tag: Tag, postCount: int}>
     */
    public function allWithTotalPostCount(): array
    {
        return $this->tags->findAllWithTotalPostCount();
    }

    public function findBySlug(string $slug): ?Tag
    {
        return $this->tags->findBySlug($slug);
    }

    public function findById(int $id): ?Tag
    {
        return $this->tags->findById($id);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{tag: ?Tag, errors: array<string, string>}
     */
    public function create(array $input): array
    {
        $normalized = $this->validateAndNormalize($input, null);
        if ($normalized['errors'] !== []) {
            return ['tag' => null, 'errors' => $normalized['errors']];
        }

        $tag = $this->tags->create(
            slug: $normalized['slug'],
            name: $normalized['name'],
        );

        return ['tag' => $tag, 'errors' => []];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{tag: ?Tag, errors: array<string, string>}
     */
    public function update(Tag $existing, array $input): array
    {
        $normalized = $this->validateAndNormalize($input, $existing->id);
        if ($normalized['errors'] !== []) {
            return ['tag' => null, 'errors' => $normalized['errors']];
        }

        $tag = $this->tags->update(
            id: $existing->id,
            slug: $normalized['slug'],
            name: $normalized['name'],
        );

        return ['tag' => $tag, 'errors' => []];
    }

    public function delete(int $id): bool
    {
        return $this->tags->delete($id);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{name: string, slug: string, errors: array<string, string>}
     */
    private function validateAndNormalize(array $input, ?int $excludeId): array
    {
        $errors = [];

        $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
        if ($name === '' || mb_strlen($name) > 120) {
            $errors['name'] = 'admin.tags.error_name_required';
        }

        $rawSlug = is_string($input['slug'] ?? null) ? strtolower(trim($input['slug'])) : '';
        $slug = '';
        if ($rawSlug === '') {
            $base = Slugger::slugify($name, 120, 'tag');
            $slug = Slugger::makeUnique(
                $base,
                fn (string $candidate): bool => $this->tags->slugExists($candidate, $excludeId),
                120
            );
        } elseif (!Slugger::isValid($rawSlug, 120)) {
            $errors['slug'] = 'admin.tags.error_slug_invalid';
        } elseif ($this->tags->slugExists($rawSlug, $excludeId)) {
            $errors['slug'] = 'admin.tags.error_slug_taken';
        } else {
            $slug = $rawSlug;
        }

        return [
            'name' => $name,
            'slug' => $slug,
            'errors' => $errors,
        ];
    }
}
