<?php

declare(strict_types=1);

namespace App\Http\Controller\Public;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Translator;
use App\Core\ViewRenderer;
use App\Domain\Dto\PaginatedPosts;
use App\Domain\Entity\Category;
use App\Domain\Entity\Tag;
use App\Domain\Entity\User;
use App\Domain\Enum\CommentStatus;
use App\Service\CategoryService;
use App\Service\CommentService;
use App\Service\PostService;
use App\Service\SettingService;
use App\Service\TagService;

final class BlogController
{
    public function __construct(
        private readonly PostService $posts,
        private readonly CategoryService $categories,
        private readonly TagService $tags,
        private readonly CommentService $comments,
        private readonly SettingService $settings,
        private readonly ViewRenderer $view,
        private readonly Translator $translator,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request): Response
    {
        $query = $this->normalizeQuery($request->query('q'));
        $categorySlug = $this->normalizeSlug($request->query('category'));
        $page = max(1, (int) $request->query('page', 1));

        $activeCategory = null;
        if ($categorySlug !== null) {
            $activeCategory = $this->categories->findBySlug($categorySlug);
            if ($activeCategory === null) {
                throw HttpException::notFound($this->translator->translate('error.not_found_message'));
            }
        }

        $paginated = $this->posts->listPublished(
            query: $query,
            categoryId: $activeCategory?->id,
            page: $page
        );

        $basePath = '/';
        $extraParams = [];
        if ($activeCategory !== null) {
            $extraParams['category'] = $activeCategory->slug;
        }

        return $this->respondWithListing(
            request: $request,
            paginated: $paginated,
            basePath: $basePath,
            searchAction: '/',
            query: $query,
            extraQueryParams: $extraParams,
            activeCategory: $activeCategory
        );
    }

    public function category(Request $request): Response
    {
        $slug = (string) $request->route('slug', '');
        $category = $this->categories->findBySlug($slug);
        if ($category === null) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        $query = $this->normalizeQuery($request->query('q'));
        $page = max(1, (int) $request->query('page', 1));

        $paginated = $this->posts->listPublished(
            query: $query,
            categoryId: $category->id,
            page: $page
        );

        $basePath = '/category/' . rawurlencode($category->slug);

        return $this->respondWithListing(
            request: $request,
            paginated: $paginated,
            basePath: $basePath,
            searchAction: $basePath,
            query: $query,
            activeCategory: $category
        );
    }

    public function tag(Request $request): Response
    {
        $slug = (string) $request->route('slug', '');
        $tag = $this->tags->findBySlug($slug);
        if ($tag === null) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        $query = $this->normalizeQuery($request->query('q'));
        $page = max(1, (int) $request->query('page', 1));

        $paginated = $this->posts->listPublished(
            query: $query,
            tagId: $tag->id,
            page: $page
        );

        $basePath = '/tag/' . rawurlencode($tag->slug);

        return $this->respondWithListing(
            request: $request,
            paginated: $paginated,
            basePath: $basePath,
            searchAction: $basePath,
            query: $query,
            activeTag: $tag
        );
    }

    public function author(Request $request): Response
    {
        $authorId = (int) $request->route('id', 0);
        $author = $authorId > 0 ? $this->posts->findAuthor($authorId) : null;
        if ($author === null) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        $query = $this->normalizeQuery($request->query('q'));
        $page = max(1, (int) $request->query('page', 1));

        $paginated = $this->posts->listPublished(
            query: $query,
            authorId: $author->id,
            page: $page
        );

        $basePath = '/author/' . $author->id;

        return $this->respondWithListing(
            request: $request,
            paginated: $paginated,
            basePath: $basePath,
            searchAction: $basePath,
            query: $query,
            activeAuthor: $author
        );
    }

    public function show(Request $request): Response
    {
        $slug = (string) $request->route('slug', '');
        $post = $this->posts->findPublishedBySlug($slug);
        if ($post === null) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $sanitizedContent = $this->posts->sanitizeHtml($post->content);
        $readTime = $this->posts->calculateReadTime($post->content);
        $relatedPosts = $this->posts->relatedPosts($post, 3);
        $approvedComments = $this->comments->approvedForPost($post->id);
        $commentsEnabled = (bool) ($siteData['commentsEnabled'] ?? true);

        $commentErrors = $this->session->getFlash('comment_errors', []);
        $commentOld = $this->session->getFlash('comment_old', []);

        $scheme = $request->isHttps() ? 'https' : 'http';
        $host = $request->header('host') ?? 'localhost';
        $canonicalUrl = $scheme . '://' . $host . '/post/' . rawurlencode($post->slug);

        return $this->renderHtml('public/post_show', [
            'pageTitle' => $post->title . ' — ' . $siteName,
            'metaDescription' => $post->excerpt !== '' ? $post->excerpt : (string) ($siteData['seoDescription'] ?? ''),
            'ogImage' => $post->coverImagePath ?? ($siteData['seoOgImage'] ?? ''),
            'post' => $post,
            'sanitizedContent' => $sanitizedContent,
            'readTime' => $readTime,
            'relatedPosts' => $relatedPosts,
            'approvedComments' => $approvedComments,
            'commentsEnabled' => $commentsEnabled,
            'commentErrors' => is_array($commentErrors) ? $commentErrors : [],
            'commentOld' => is_array($commentOld) ? $commentOld : [],
            'canonicalUrl' => $canonicalUrl,
        ]);
    }

    public function storeComment(Request $request): Response
    {
        $slug = (string) $request->route('slug', '');
        $post = $this->posts->findPublishedBySlug($slug);
        if ($post === null) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        $result = $this->comments->submit($post, $request->post(), null);

        if ($result['errors'] !== []) {
            if (isset($result['errors']['form'])) {
                $this->session->setFlash('error', $this->translator->translate($result['errors']['form']));
                return Response::redirect('/post/' . rawurlencode($post->slug) . '#comments');
            }

            $translatedErrors = [];
            foreach ($result['errors'] as $field => $errorKey) {
                $translatedErrors[$field] = $this->translator->translate($errorKey);
            }

            $rawName = $request->post('author_name', '');
            $rawEmail = $request->post('author_email', '');
            $rawBody = $request->post('body', '');

            $this->session->setFlash('comment_errors', $translatedErrors);
            $this->session->setFlash('comment_old', [
                'author_name' => is_string($rawName) ? trim($rawName) : '',
                'author_email' => is_string($rawEmail) ? trim($rawEmail) : '',
                'body' => is_string($rawBody) ? trim($rawBody) : '',
            ]);

            return Response::redirect('/post/' . rawurlencode($post->slug) . '#comment-form');
        }

        $comment = $result['comment'];
        $successKey = $comment !== null && $comment->status === CommentStatus::Approved
            ? 'comment.submitted_approved'
            : 'comment.submitted_pending';

        $this->session->setFlash('success', $this->translator->translate($successKey));

        return Response::redirect('/post/' . rawurlencode($post->slug) . '#comments');
    }

    /**
     * @param array<string, string> $extraQueryParams
     */
    private function respondWithListing(
        Request $request,
        PaginatedPosts $paginated,
        string $basePath,
        string $searchAction,
        ?string $query,
        array $extraQueryParams = [],
        ?Category $activeCategory = null,
        ?Tag $activeTag = null,
        ?User $activeAuthor = null,
    ): Response {
        $nextPage = $paginated->page + 1;
        $nextPageUrl = $this->buildPaginationUrl($basePath, $nextPage, $query, $extraQueryParams);
        $previousPageUrl = $paginated->page > 1
            ? $this->buildPaginationUrl($basePath, $paginated->page - 1, $query, $extraQueryParams)
            : null;

        if ($request->wantsJson()) {
            $cardsHtml = '';
            foreach ($paginated->items as $post) {
                $cardsHtml .= $this->view->partial('partials/post_card', ['post' => $post]);
            }

            return Response::json([
                'html' => $cardsHtml,
                'hasMore' => $paginated->hasMore(),
                'nextPage' => $nextPage,
                'nextUrl' => $nextPageUrl,
                'page' => $paginated->page,
                'total' => $paginated->total,
            ]);
        }

        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $badgeText = $siteData['heroBadge'] ?? $this->translator->translate('blog.badge');
        $heroTitle = $siteData['heroTitle'] ?? $this->translator->translate('blog.hero_title');
        $heroSubtitle = $siteData['heroSubtitle'] ?? $this->translator->translate('blog.hero_subtitle');

        if ($activeCategory !== null) {
            $badgeText = $this->translator->translate('blog.category_badge');
            $heroTitle = $activeCategory->name;
            $heroSubtitle = $activeCategory->description !== ''
                ? $activeCategory->description
                : $this->translator->translate('blog.category_heading', ['name' => $activeCategory->name]);
        } elseif ($activeTag !== null) {
            $badgeText = $this->translator->translate('blog.tag_badge');
            $heroTitle = $this->translator->translate('blog.tag_heading', ['name' => $activeTag->name]);
            $heroSubtitle = $this->translator->translate('blog.hero_subtitle');
        } elseif ($activeAuthor !== null) {
            $badgeText = $this->translator->translate('blog.author_badge');
            $heroTitle = $this->translator->translate('blog.author_heading', ['name' => $activeAuthor->name]);
            $heroSubtitle = $activeAuthor->bio !== ''
                ? $activeAuthor->bio
                : $this->translator->translate('blog.hero_subtitle');
        }

        $pageTitle = $heroTitle . ' — ' . $siteName;
        if ($paginated->page > 1) {
            $pageTitle .= ' (' . $this->translator->translate('blog.page_title_page', ['page' => $paginated->page]) . ')';
        }

        $categoriesWithCounts = $this->categories->allWithPublishedCount();

        return $this->renderHtml('public/home', [
            'pageTitle' => $pageTitle,
            'metaDescription' => (string) ($siteData['seoDescription'] ?? ''),
            'ogImage' => (string) ($siteData['seoOgImage'] ?? ''),
            'badgeText' => $badgeText,
            'heroTitle' => $heroTitle,
            'heroSubtitle' => $heroSubtitle,
            'showRibbons' => (bool) ($siteData['showRibbons'] ?? true),
            'searchAction' => $searchAction,
            'searchQuery' => $query ?? '',
            'clearSearchUrl' => $basePath,
            'categoriesWithCounts' => $categoriesWithCounts,
            'activeCategory' => $activeCategory,
            'activeTag' => $activeTag,
            'activeAuthor' => $activeAuthor,
            'posts' => $paginated->items,
            'totalPosts' => $paginated->total,
            'currentPage' => $paginated->page,
            'totalPages' => $paginated->totalPages(),
            'hasMore' => $paginated->hasMore(),
            'nextPage' => $nextPage,
            'nextPageUrl' => $nextPageUrl,
            'previousPageUrl' => $previousPageUrl,
        ]);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderHtml(string $template, array $data = []): Response
    {
        $flashes = [];
        foreach (['success', 'error', 'warning', 'info'] as $type) {
            $value = $this->session->getFlash($type);
            if (is_string($value) && $value !== '') {
                $flashes[$type] = $value;
            }
        }

        $data['flashes'] = $flashes;

        return Response::html($this->view->render($template, $data));
    }

    private function normalizeQuery(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? mb_substr($trimmed, 0, 120) : null;
    }

    private function normalizeSlug(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @param array<string, string> $extraParams
     */
    private function buildPaginationUrl(
        string $basePath,
        int $page,
        ?string $query,
        array $extraParams = [],
    ): string {
        $params = $extraParams;
        if ($query !== null && $query !== '') {
            $params['q'] = $query;
        }
        if ($page > 1) {
            $params['page'] = (string) $page;
        }

        if ($params === []) {
            return $basePath;
        }

        return $basePath . '?' . http_build_query($params);
    }
}
