<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Slugger;
use App\Domain\Dto\PaginatedPosts;
use App\Domain\Entity\Post;
use App\Domain\Entity\User;
use App\Domain\Enum\Locale;
use App\Domain\Enum\PostStatus;
use App\Repository\Contract\CategoryRepositoryInterface;
use App\Repository\Contract\PostRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;
use DOMDocument;
use DOMElement;
use DOMNode;
use Throwable;

final class PostService
{
    private const int ADMIN_PER_PAGE = 15;

    private const array ALLOWED_TAGS = [
        'p', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'code',
        'strong', 'b', 'em', 'i', 'u', 's',
        'a', 'br', 'hr', 'img', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
    ];

    private const array DROPPED_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed',
        'form', 'input', 'button', 'svg', 'link', 'meta',
        'math', 'template', 'noscript', 'noembed', 'noframes',
        'xmp', 'plaintext', 'textarea', 'select', 'option',
        'title', 'head', 'base',
    ];

    public function __construct(
        private readonly PostRepositoryInterface $posts,
        private readonly CategoryRepositoryInterface $categories,
        private readonly SettingService $settings,
    ) {
    }

    public function listPublished(
        ?string $query = null,
        ?int $categoryId = null,
        ?int $tagId = null,
        ?int $authorId = null,
        int $page = 1,
    ): PaginatedPosts {
        $perPage = $this->settings->postsPerPage();
        $maxSafePage = max(1, intdiv(PHP_INT_MAX - 1, $perPage));
        $page = max(1, min($page, $maxSafePage));
        $offset = ($page - 1) * $perPage;
        $normalizedQuery = ($query !== null && trim($query) !== '')
            ? mb_substr(trim($query), 0, 120)
            : null;

        $total = $this->posts->countPublished($normalizedQuery, $categoryId, $tagId, $authorId);
        $items = ($total > 0 && $offset < $total)
            ? $this->posts->findPublished($normalizedQuery, $categoryId, $tagId, $authorId, $perPage, $offset)
            : [];

        return new PaginatedPosts($items, $total, $page, $perPage);
    }

    public function listForAdmin(
        ?string $query = null,
        ?PostStatus $status = null,
        ?int $categoryId = null,
        ?Locale $locale = null,
        int $page = 1,
    ): PaginatedPosts {
        $perPage = self::ADMIN_PER_PAGE;
        $maxSafePage = max(1, intdiv(PHP_INT_MAX - 1, $perPage));
        $page = max(1, min($page, $maxSafePage));
        $normalizedQuery = ($query !== null && trim($query) !== '')
            ? mb_substr(trim($query), 0, 120)
            : null;

        $total = $this->posts->countForAdmin($normalizedQuery, $status, $categoryId, $locale);
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;
        $items = $total > 0
            ? $this->posts->findForAdmin($normalizedQuery, $status, $categoryId, $locale, $perPage, $offset)
            : [];

        return new PaginatedPosts($items, $total, $page, $perPage);
    }

    public function findById(int $id): ?Post
    {
        return $this->posts->findById($id);
    }

    public function countAll(): int
    {
        return $this->posts->countAll();
    }

    public function countByStatus(PostStatus $status): int
    {
        return $this->posts->countByStatus($status);
    }

    /**
     * @return list<Post>
     */
    public function findRecentForAdmin(int $limit = 5): array
    {
        return $this->posts->findRecent($limit);
    }

    public function findPublishedBySlug(string $slug): ?Post
    {
        return $this->posts->findPublishedBySlug($slug);
    }

    /**
     * @return list<Post>
     */
    public function relatedPosts(Post $post, int $limit = 3): array
    {
        return $this->posts->findRelated($post->id, $post->categoryId, $limit);
    }

    public function findAuthor(int $authorId): ?User
    {
        return $this->posts->findAuthorById($authorId);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{post: ?Post, errors: array<string, string>}
     */
    public function createForAdmin(
        User $actor,
        array $input,
        ?string $uploadedCoverPath,
        bool $canPublish,
    ): array {
        $normalized = $this->validateAndNormalize($input, null, $uploadedCoverPath, false, $canPublish);
        if ($normalized['errors'] !== []) {
            return ['post' => null, 'errors' => $normalized['errors']];
        }

        $data = $normalized['data'];
        $post = $this->posts->create(
            authorId: $actor->id,
            categoryId: $data['category_id'],
            slug: $data['slug'],
            title: $data['title'],
            excerpt: $data['excerpt'],
            content: $data['content'],
            coverImagePath: $data['cover_image_path'],
            locale: $data['locale'],
            status: $data['status'],
            isFeatured: $data['is_featured'],
            publishedAt: $data['published_at'],
            tagIds: $data['tag_ids'],
        );

        return ['post' => $post, 'errors' => []];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{post: ?Post, errors: array<string, string>}
     */
    public function updateForAdmin(
        Post $existing,
        array $input,
        ?string $uploadedCoverPath,
        bool $removeCover,
        bool $canPublish,
    ): array {
        $normalized = $this->validateAndNormalize($input, $existing, $uploadedCoverPath, $removeCover, $canPublish);
        if ($normalized['errors'] !== []) {
            return ['post' => null, 'errors' => $normalized['errors']];
        }

        $data = $normalized['data'];
        $updated = $this->posts->update(
            id: $existing->id,
            categoryId: $data['category_id'],
            slug: $data['slug'],
            title: $data['title'],
            excerpt: $data['excerpt'],
            content: $data['content'],
            coverImagePath: $data['cover_image_path'],
            locale: $data['locale'],
            status: $data['status'],
            isFeatured: $data['is_featured'],
            publishedAt: $data['published_at'],
            tagIds: $data['tag_ids'],
        );

        return ['post' => $updated, 'errors' => []];
    }

    public function deleteById(int $id): bool
    {
        return $this->posts->delete($id);
    }

    public function calculateReadTime(string $htmlContent): int
    {
        $plain = trim(html_entity_decode(strip_tags($htmlContent), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($plain === '') {
            return 1;
        }

        $words = preg_split('/\s+/u', $plain, -1, PREG_SPLIT_NO_EMPTY);
        $count = is_array($words) ? count($words) : 0;

        return max(1, (int) ceil($count / 200));
    }

    public function sanitizeHtml(string $html): string
    {
        $trimmed = trim(str_replace("\0", '', $html));
        if ($trimmed === '') {
            return '';
        }

        $previousState = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $loaded = $dom->loadHTML(
            '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>'
            . $trimmed
            . '</body></html>'
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previousState);

        if (!$loaded) {
            return htmlspecialchars($trimmed, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        $root = $dom->getElementsByTagName('body')->item(0);
        if (!$root instanceof DOMElement) {
            return '';
        }

        $this->sanitizeChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= (string) $dom->saveHTML($child);
        }

        return $output;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{
     *     errors: array<string, string>,
     *     data: array{
     *         title: string,
     *         slug: string,
     *         category_id: int,
     *         locale: Locale,
     *         excerpt: string,
     *         content: string,
     *         cover_image_path: ?string,
     *         status: PostStatus,
     *         is_featured: bool,
     *         published_at: ?DateTimeImmutable,
     *         tag_ids: list<int>,
     *     }
     * }
     */
    private function validateAndNormalize(
        array $input,
        ?Post $existing,
        ?string $uploadedCoverPath,
        bool $removeCover,
        bool $canPublish,
    ): array {
        $errors = [];

        $title = is_string($input['title'] ?? null) ? trim($input['title']) : '';
        if ($title === '' || mb_strlen($title) > 255) {
            $errors['title'] = 'admin.posts.error_title_required';
        }

        $rawSlug = is_string($input['slug'] ?? null) ? strtolower(trim($input['slug'])) : '';
        $excludeId = $existing?->id;
        $slug = '';
        if ($rawSlug === '') {
            $base = Slugger::slugify($title, 200, 'post');
            $slug = Slugger::makeUnique(
                $base,
                fn (string $candidate): bool => $this->posts->slugExists($candidate, $excludeId),
                200
            );
        } elseif (!Slugger::isValid($rawSlug, 200)) {
            $errors['slug'] = 'admin.posts.error_slug_invalid';
        } elseif ($this->posts->slugExists($rawSlug, $excludeId)) {
            $errors['slug'] = 'admin.posts.error_slug_taken';
        } else {
            $slug = $rawSlug;
        }

        $categoryId = is_scalar($input['category_id'] ?? null) ? (int) $input['category_id'] : 0;
        if ($categoryId <= 0 || $this->categories->findById($categoryId) === null) {
            $errors['category_id'] = 'admin.posts.error_category_invalid';
        }

        $rawLocale = is_string($input['locale'] ?? null) ? $input['locale'] : null;
        $locale = Locale::tryFromInput($rawLocale);
        if ($locale === null) {
            $errors['locale'] = 'admin.posts.error_locale_invalid';
            $locale = $existing?->locale ?? Locale::En;
        }

        $excerpt = is_string($input['excerpt'] ?? null) ? trim($input['excerpt']) : '';
        if ($excerpt === '' || mb_strlen($excerpt) > 1000) {
            $errors['excerpt'] = 'admin.posts.error_excerpt_required';
        }

        $rawContent = is_string($input['content'] ?? null) ? $input['content'] : '';
        $sanitizedContent = $this->sanitizeHtml($rawContent);
        $plainContent = trim(html_entity_decode(strip_tags($sanitizedContent), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($sanitizedContent === '' || ($plainContent === '' && !str_contains($sanitizedContent, '<img'))) {
            $errors['content'] = 'admin.posts.error_content_required';
        }

        $rawStatus = is_string($input['status'] ?? null) ? $input['status'] : null;
        $requestedStatus = PostStatus::tryFromInput($rawStatus);

        if ($existing === null) {
            if (!$canPublish) {
                if ($requestedStatus !== null && $requestedStatus !== PostStatus::Draft) {
                    $errors['status'] = 'admin.posts.error_publish_permission';
                }
                $status = PostStatus::Draft;
            } else {
                $status = $requestedStatus ?? PostStatus::Draft;
            }
        } else {
            if (!$canPublish) {
                if ($requestedStatus !== null && $requestedStatus !== $existing->status) {
                    $errors['status'] = 'admin.posts.error_publish_permission';
                }
                $status = $existing->status;
            } else {
                $status = $requestedStatus ?? $existing->status;
            }
        }

        $rawPublishedAt = is_string($input['published_at'] ?? null) ? trim($input['published_at']) : '';
        $parsedPublishedAt = null;
        if ($rawPublishedAt !== '') {
            $parsedPublishedAt = $this->parsePublishedAt($rawPublishedAt);
            if ($parsedPublishedAt === null) {
                $errors['published_at'] = 'admin.posts.error_published_at_invalid';
            }
        }

        $publishedAt = match ($status) {
            PostStatus::Published => $parsedPublishedAt ?? $existing?->publishedAt ?? new DateTimeImmutable('now', new DateTimeZone('UTC')),
            PostStatus::Draft => $parsedPublishedAt,
            PostStatus::Archived => $parsedPublishedAt ?? $existing?->publishedAt,
        };

        $rawFeatured = $input['is_featured'] ?? '';
        $isFeatured = is_scalar($rawFeatured) && in_array((string) $rawFeatured, ['1', 'on', 'true', 'yes'], true);

        $coverImagePath = null;
        if ($uploadedCoverPath !== null) {
            $coverImagePath = $uploadedCoverPath;
        } elseif (!$removeCover) {
            $rawCoverUrl = is_string($input['cover_image_url'] ?? null) ? trim($input['cover_image_url']) : '';
            if ($rawCoverUrl !== '') {
                if (strlen($rawCoverUrl) > 500 || !$this->isValidCoverUrl($rawCoverUrl)) {
                    $errors['cover_image_url'] = 'admin.posts.error_cover_url_invalid';
                } else {
                    $coverImagePath = $rawCoverUrl;
                }
            }
        }

        $rawTagIds = is_array($input['tag_ids'] ?? null) ? $input['tag_ids'] : [];
        $tagIds = array_values(array_unique(array_filter(
            array_map('intval', $rawTagIds),
            static fn (int $id): bool => $id > 0
        )));

        return [
            'errors' => $errors,
            'data' => [
                'title' => $title,
                'slug' => $slug,
                'category_id' => $categoryId,
                'locale' => $locale,
                'excerpt' => $excerpt,
                'content' => $sanitizedContent,
                'cover_image_path' => $coverImagePath,
                'status' => $status,
                'is_featured' => $isFeatured,
                'published_at' => $publishedAt,
                'tag_ids' => $tagIds,
            ],
        ];
    }

    private function parsePublishedAt(string $value): ?DateTimeImmutable
    {
        $utc = new DateTimeZone('UTC');
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d'] as $format) {
            $dt = DateTimeImmutable::createFromFormat('!' . $format, $value, $utc);
            if ($dt instanceof DateTimeImmutable) {
                $dtErrors = DateTimeImmutable::getLastErrors();
                if ($dtErrors === false || ($dtErrors['warning_count'] === 0 && $dtErrors['error_count'] === 0)) {
                    return $dt;
                }
            }
        }

        try {
            return (new DateTimeImmutable($value, $utc))->setTimezone($utc);
        } catch (Throwable) {
            return null;
        }
    }

    private function isValidCoverUrl(string $url): bool
    {
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }

        if (str_starts_with($url, '/')) {
            return !str_starts_with($url, '//')
                && !str_contains($url, '\\')
                && !str_contains($url, '..');
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        return is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true);
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tagName = strtolower($child->tagName);

                if (in_array($tagName, self::DROPPED_TAGS, true)) {
                    $parent->removeChild($child);
                    continue;
                }

                $this->sanitizeChildren($child);

                if (!in_array($tagName, self::ALLOWED_TAGS, true)) {
                    while ($child->firstChild !== null) {
                        $parent->insertBefore($child->firstChild, $child);
                    }
                    $parent->removeChild($child);
                    continue;
                }

                $this->sanitizeAttributes($child, $tagName);
            } elseif ($child->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($child);
            }
        }
    }

    private function sanitizeAttributes(DOMElement $element, string $tagName): void
    {
        $allowedAttributes = match ($tagName) {
            'a' => ['href', 'title', 'target', 'rel'],
            'img' => ['src', 'alt', 'title', 'width', 'height'],
            'code', 'pre' => ['class'],
            default => [],
        };

        $attributeNames = [];
        foreach ($element->attributes as $attribute) {
            $attributeNames[] = $attribute->name;
        }

        foreach ($attributeNames as $attrName) {
            $lower = strtolower($attrName);
            if (!in_array($lower, $allowedAttributes, true)) {
                $element->removeAttribute($attrName);
            }
        }

        if ($tagName === 'a') {
            $href = trim($element->getAttribute('href'));
            if (!$this->isSafeUrl($href, true)) {
                $element->removeAttribute('href');
            }
            if ($element->getAttribute('target') === '_blank') {
                $element->setAttribute('rel', 'noopener noreferrer');
            } elseif ($element->hasAttribute('target')) {
                $element->removeAttribute('target');
            }
        }

        if ($tagName === 'img') {
            $src = trim($element->getAttribute('src'));
            if (!$this->isSafeUrl($src, false)) {
                $element->parentNode?->removeChild($element);
                return;
            }
        }

        if (($tagName === 'code' || $tagName === 'pre') && $element->hasAttribute('class')) {
            $class = trim($element->getAttribute('class'));
            if (preg_match('/^language-[a-zA-Z0-9_-]+$/', $class) !== 1) {
                $element->removeAttribute('class');
            }
        }
    }

    private function isSafeUrl(string $url, bool $allowFragment): bool
    {
        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }

        if ($allowFragment && str_starts_with($url, '#')) {
            return true;
        }

        if (str_starts_with($url, '/')) {
            return !str_starts_with($url, '//') && !str_contains($url, '\\');
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        return is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true);
    }
}
