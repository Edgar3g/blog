<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Translator;
use App\Core\ViewRenderer;
use App\Domain\Entity\User;
use App\Domain\Enum\CommentStatus;
use App\Domain\Enum\PostStatus;
use App\Repository\Contract\UserRepositoryInterface;
use App\Service\CategoryService;
use App\Service\CommentService;
use App\Service\PostService;
use App\Service\SettingService;

final class DashboardController
{
    public function __construct(
        private readonly PostService $posts,
        private readonly CategoryService $categories,
        private readonly CommentService $comments,
        private readonly UserRepositoryInterface $users,
        private readonly SettingService $settings,
        private readonly ViewRenderer $view,
        private readonly Translator $translator,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request): Response
    {
        $user = $request->attribute('auth_user');
        if (!$user instanceof User) {
            throw HttpException::unauthorized();
        }

        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $dashboardTitle = $this->translator->translate('admin.dashboard');

        $stats = [
            'publishedPosts' => $this->posts->countByStatus(PostStatus::Published),
            'draftPosts' => $this->posts->countByStatus(PostStatus::Draft),
            'totalPosts' => $this->posts->countAll(),
            'totalCategories' => $this->categories->countAll(),
            'totalUsers' => $this->users->countAll(),
            'pendingComments' => $this->comments->countByStatus(CommentStatus::Pending),
            'approvedComments' => $this->comments->countByStatus(CommentStatus::Approved),
            'totalComments' => $this->comments->countAll(),
        ];

        $recentPosts = $this->posts->findRecentForAdmin(5);

        $flashes = [];
        foreach (['success', 'error', 'warning', 'info'] as $type) {
            $value = $this->session->getFlash($type);
            if (is_string($value) && $value !== '') {
                $flashes[$type] = $value;
            }
        }

        return Response::html($this->view->render('admin/dashboard', [
            'pageTitle' => $dashboardTitle . ' — ' . $siteName,
            'topbarTitle' => $dashboardTitle,
            'stats' => $stats,
            'recentPosts' => $recentPosts,
            'flashes' => $flashes,
        ], 'layouts/admin'));
    }
}
