<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Translator;
use App\Core\ViewRenderer;
use App\Domain\Entity\Post;
use App\Domain\Entity\User;
use App\Domain\Enum\Locale;
use App\Domain\Enum\PostStatus;
use App\Service\AuthorizationService;
use App\Service\CategoryService;
use App\Service\MediaUploadService;
use App\Service\PostService;
use App\Service\SettingService;
use App\Service\TagService;

final class PostController
{
    public function __construct(
        private readonly PostService $posts,
        private readonly CategoryService $categories,
        private readonly TagService $tags,
        private readonly MediaUploadService $media,
        private readonly AuthorizationService $authorization,
        private readonly SettingService $settings,
        private readonly ViewRenderer $view,
        private readonly Translator $translator,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request): Response
    {
        $this->requireUser($request);

        $rawQuery = $request->query('q');
        $query = is_string($rawQuery) && trim($rawQuery) !== '' ? trim($rawQuery) : null;

        $rawStatus = $request->query('status');
        $status = is_string($rawStatus) ? PostStatus::tryFromInput($rawStatus) : null;

        $rawCategory = $request->query('category_id');
        if ($rawCategory === null || $rawCategory === '') {
            $rawCategory = $request->query('category');
        }
        $categoryId = is_scalar($rawCategory) && (int) $rawCategory > 0 ? (int) $rawCategory : null;

        $rawLocale = $request->query('locale');
        $locale = is_string($rawLocale) ? Locale::tryFromInput($rawLocale) : null;

        $page = max(1, (int) $request->query('page', 1));
        $paginated = $this->posts->listForAdmin($query, $status, $categoryId, $locale, $page);

        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $title = $this->translator->translate('admin.posts.title');

        return Response::html($this->view->render('admin/posts/index', [
            'pageTitle' => $title . ' — ' . $siteName,
            'topbarTitle' => $title,
            'posts' => $paginated->items,
            'total' => $paginated->total,
            'page' => $paginated->page,
            'perPage' => $paginated->perPage,
            'totalPages' => $paginated->totalPages(),
            'categories' => $this->categories->all(),
            'filters' => [
                'q' => $query ?? '',
                'status' => $status?->value ?? '',
                'category_id' => $categoryId !== null ? (string) $categoryId : '',
                'locale' => $locale?->value ?? '',
            ],
            'flashes' => $this->collectFlashes(),
        ], 'layouts/admin'));
    }

    public function create(Request $request): Response
    {
        $user = $this->requireUser($request);
        $canPublish = $this->authorization->hasPermission($user, 'posts.publish');

        $errors = $this->session->getFlash('post_errors', []);
        $old = $this->session->getFlash('post_old', []);

        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $title = $this->translator->translate('admin.posts.create_title');

        return Response::html($this->view->render('admin/posts/form', [
            'pageTitle' => $title . ' — ' . $siteName,
            'topbarTitle' => $title,
            'post' => null,
            'categories' => $this->categories->all(),
            'tags' => $this->tags->all(),
            'errors' => is_array($errors) ? $errors : [],
            'old' => is_array($old) ? $old : [],
            'canPublish' => $canPublish,
            'flashes' => $this->collectFlashes(),
        ], 'layouts/admin'));
    }

    public function store(Request $request): Response
    {
        $user = $this->requireUser($request);
        $canPublish = $this->authorization->hasPermission($user, 'posts.publish');
        $postInput = $request->post();

        $uploadedCoverPath = null;
        $coverFile = $request->file('cover_image');
        if ($this->media->hasUpload($coverFile)) {
            $uploadResult = $this->media->upload($coverFile ?? [], 'covers');
            if ($uploadResult['errorKey'] !== null) {
                $this->session->setFlash('post_errors', [
                    'cover_image' => $this->translator->translate($uploadResult['errorKey']),
                ]);
                $this->session->setFlash('post_old', $postInput);

                return Response::redirect('/admin/posts/create');
            }
            $uploadedCoverPath = $uploadResult['path'];
        }

        $result = $this->posts->createForAdmin($user, $postInput, $uploadedCoverPath, $canPublish);
        if ($result['errors'] !== []) {
            $this->media->delete($uploadedCoverPath);
            $this->session->setFlash('post_errors', $this->translateErrors($result['errors']));
            $this->session->setFlash('post_old', $postInput);

            return Response::redirect('/admin/posts/create');
        }

        $this->session->setFlash('success', $this->translator->translate('admin.posts.created_success'));

        return Response::redirect('/admin/posts');
    }

    public function edit(Request $request): Response
    {
        $user = $this->requireUser($request);
        $post = $this->findPostOrFail($request);
        $this->assertCanEdit($user, $post);

        $canPublish = $this->authorization->hasPermission($user, 'posts.publish');
        $errors = $this->session->getFlash('post_errors', []);
        $old = $this->session->getFlash('post_old', []);

        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $title = $this->translator->translate('admin.posts.edit_title');

        return Response::html($this->view->render('admin/posts/form', [
            'pageTitle' => $title . ' — ' . $siteName,
            'topbarTitle' => $title,
            'post' => $post,
            'categories' => $this->categories->all(),
            'tags' => $this->tags->all(),
            'errors' => is_array($errors) ? $errors : [],
            'old' => is_array($old) ? $old : [],
            'canPublish' => $canPublish,
            'flashes' => $this->collectFlashes(),
        ], 'layouts/admin'));
    }

    public function update(Request $request): Response
    {
        $user = $this->requireUser($request);
        $post = $this->findPostOrFail($request);
        $this->assertCanEdit($user, $post);

        $canPublish = $this->authorization->hasPermission($user, 'posts.publish');
        $postInput = $request->post();

        $uploadedCoverPath = null;
        $coverFile = $request->file('cover_image');
        if ($this->media->hasUpload($coverFile)) {
            $uploadResult = $this->media->upload($coverFile ?? [], 'covers');
            if ($uploadResult['errorKey'] !== null) {
                $this->session->setFlash('post_errors', [
                    'cover_image' => $this->translator->translate($uploadResult['errorKey']),
                ]);
                $this->session->setFlash('post_old', $postInput);

                return Response::redirect('/admin/posts/' . $post->id . '/edit');
            }
            $uploadedCoverPath = $uploadResult['path'];
        }

        $rawRemoveCover = $request->post('remove_cover', '');
        $removeCover = is_scalar($rawRemoveCover) && in_array((string) $rawRemoveCover, ['1', 'on', 'true', 'yes'], true);
        $result = $this->posts->updateForAdmin($post, $postInput, $uploadedCoverPath, $removeCover, $canPublish);
        if ($result['errors'] !== []) {
            $this->media->delete($uploadedCoverPath);
            $this->session->setFlash('post_errors', $this->translateErrors($result['errors']));
            $this->session->setFlash('post_old', $postInput);

            return Response::redirect('/admin/posts/' . $post->id . '/edit');
        }

        $updatedPost = $result['post'];
        if (!$updatedPost instanceof Post) {
            $this->media->delete($uploadedCoverPath);
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        if ($post->coverImagePath !== null && $post->coverImagePath !== $updatedPost->coverImagePath) {
            $this->media->delete($post->coverImagePath);
        }

        $this->session->setFlash('success', $this->translator->translate('admin.posts.updated_success'));

        return Response::redirect('/admin/posts');
    }

    public function delete(Request $request): Response
    {
        $user = $this->requireUser($request);
        $post = $this->findPostOrFail($request);
        $this->assertCanDelete($user, $post);

        if ($this->posts->deleteById($post->id) && $post->coverImagePath !== null) {
            $this->media->delete($post->coverImagePath);
        }

        $this->session->setFlash('success', $this->translator->translate('admin.posts.deleted_success'));

        return Response::redirect('/admin/posts');
    }

    private function requireUser(Request $request): User
    {
        $user = $request->attribute('auth_user');
        if (!$user instanceof User) {
            throw HttpException::unauthorized();
        }

        return $user;
    }

    private function findPostOrFail(Request $request): Post
    {
        $id = (int) $request->route('id', 0);
        if ($id <= 0) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        $post = $this->posts->findById($id);
        if ($post === null) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        return $post;
    }

    private function assertCanEdit(User $user, Post $post): void
    {
        if ($this->authorization->hasPermission($user, 'posts.edit_any')) {
            return;
        }

        if ($this->authorization->hasPermission($user, 'posts.edit_own') && $post->authorId === $user->id) {
            return;
        }

        throw HttpException::forbidden($this->translator->translate('error.forbidden_message'));
    }

    private function assertCanDelete(User $user, Post $post): void
    {
        if ($this->authorization->hasPermission($user, 'posts.delete_any')) {
            return;
        }

        if ($this->authorization->hasPermission($user, 'posts.delete_own') && $post->authorId === $user->id) {
            return;
        }

        throw HttpException::forbidden($this->translator->translate('error.forbidden_message'));
    }

    /**
     * @param array<string, string> $errorKeys
     * @return array<string, string>
     */
    private function translateErrors(array $errorKeys): array
    {
        $translated = [];
        foreach ($errorKeys as $field => $key) {
            $translated[$field] = $this->translator->translate($key);
        }

        return $translated;
    }

    /**
     * @return array<string, string>
     */
    private function collectFlashes(): array
    {
        $flashes = [];
        foreach (['success', 'error', 'warning', 'info'] as $type) {
            $value = $this->session->getFlash($type);
            if (is_string($value) && $value !== '') {
                $flashes[$type] = $value;
            }
        }

        return $flashes;
    }
}
