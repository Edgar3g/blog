<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Translator;
use App\Core\ViewRenderer;
use App\Domain\Enum\CommentStatus;
use App\Service\CommentService;
use App\Service\SettingService;

final class CommentController
{
    public function __construct(
        private readonly CommentService $comments,
        private readonly SettingService $settings,
        private readonly ViewRenderer $view,
        private readonly Translator $translator,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request): Response
    {
        $rawStatus = $request->query('status');
        $status = is_string($rawStatus) && $rawStatus !== 'all'
            ? CommentStatus::tryFromInput($rawStatus)
            : null;

        $rawQuery = $request->query('q');
        $query = is_string($rawQuery) && trim($rawQuery) !== '' ? trim($rawQuery) : null;

        $page = max(1, (int) $request->query('page', 1));
        $paginated = $this->comments->listForAdmin($status, $query, $page);

        $statusCounts = [
            'all' => $this->comments->countAll(),
            'pending' => $this->comments->countByStatus(CommentStatus::Pending),
            'approved' => $this->comments->countByStatus(CommentStatus::Approved),
            'rejected' => $this->comments->countByStatus(CommentStatus::Rejected),
        ];

        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $title = $this->translator->translate('admin.comments.title');

        return Response::html($this->view->render('admin/comments/index', [
            'pageTitle' => $title . ' — ' . $siteName,
            'topbarTitle' => $title,
            'comments' => $paginated->items,
            'total' => $paginated->total,
            'page' => $paginated->page,
            'perPage' => $paginated->perPage,
            'totalPages' => $paginated->totalPages(),
            'filters' => [
                'status' => $status?->value ?? 'all',
                'q' => $query ?? '',
            ],
            'statusCounts' => $statusCounts,
            'flashes' => $this->collectFlashes(),
        ], 'layouts/admin'));
    }

    public function updateStatus(Request $request): Response
    {
        $id = (int) $request->route('id', 0);
        $comment = $id > 0 ? $this->comments->findById($id) : null;
        if ($comment === null) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        $rawStatus = $request->post('status');
        $status = is_string($rawStatus) ? CommentStatus::tryFromInput($rawStatus) : null;
        if ($status === null) {
            $this->session->setFlash('error', $this->translator->translate('admin.comments.error_invalid_status'));

            return Response::redirect($this->buildRedirectUrl($request));
        }

        $this->comments->updateStatus($comment->id, $status);
        $this->session->setFlash('success', $this->translator->translate('admin.comments.status_updated'));

        return Response::redirect($this->buildRedirectUrl($request));
    }

    public function delete(Request $request): Response
    {
        $id = (int) $request->route('id', 0);
        $comment = $id > 0 ? $this->comments->findById($id) : null;
        if ($comment === null) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        $this->comments->delete($comment->id);
        $this->session->setFlash('success', $this->translator->translate('admin.comments.deleted_success'));

        return Response::redirect($this->buildRedirectUrl($request));
    }

    private function buildRedirectUrl(Request $request): string
    {
        $params = [];

        $returnStatus = $request->post('return_status');
        if (is_string($returnStatus)) {
            $parsedStatus = CommentStatus::tryFromInput($returnStatus);
            if ($parsedStatus !== null) {
                $params['status'] = $parsedStatus->value;
            }
        }

        $returnQuery = $request->post('return_q');
        if (is_string($returnQuery) && trim($returnQuery) !== '') {
            $params['q'] = mb_substr(trim($returnQuery), 0, 120);
        }

        $returnPage = (int) $request->post('return_page', 1);
        if ($returnPage > 1) {
            $params['page'] = $returnPage;
        }

        return '/admin/comments' . ($params !== [] ? '?' . http_build_query($params) : '');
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
