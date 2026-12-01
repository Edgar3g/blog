<?php

declare(strict_types=1);

use App\Domain\Entity\Comment;
use App\Domain\Enum\CommentStatus;
use App\Domain\Enum\PostStatus;

$commentList = is_array($comments ?? null) ? $comments : [];
$activeFilters = is_array($filters ?? null) ? $filters : ['status' => 'all', 'q' => ''];
$activeStatus = (string) ($activeFilters['status'] ?? 'all');
$activeQuery = (string) ($activeFilters['q'] ?? '');
$counts = is_array($statusCounts ?? null) ? $statusCounts : ['all' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
$currentPage = max(1, (int) ($page ?? 1));

$tabs = [
    ['value' => 'all', 'label' => $this->t('admin.comments.status_all'), 'count' => (int) ($counts['all'] ?? 0)],
    ['value' => 'pending', 'label' => $this->t('status.pending'), 'count' => (int) ($counts['pending'] ?? 0)],
    ['value' => 'approved', 'label' => $this->t('status.approved'), 'count' => (int) ($counts['approved'] ?? 0)],
    ['value' => 'rejected', 'label' => $this->t('status.rejected'), 'count' => (int) ($counts['rejected'] ?? 0)],
];

$buildTabUrl = static function (string $statusValue) use ($activeQuery): string {
    $params = [];
    if ($statusValue !== 'all') {
        $params['status'] = $statusValue;
    }
    if ($activeQuery !== '') {
        $params['q'] = $activeQuery;
    }

    return '/admin/comments' . ($params !== [] ? '?' . http_build_query($params) : '');
};

$paginationQuery = [];
if ($activeStatus !== 'all') {
    $paginationQuery['status'] = $activeStatus;
}
if ($activeQuery !== '') {
    $paginationQuery['q'] = $activeQuery;
}
?>
<section aria-labelledby="admin-comments-heading">
    <header class="admin-page-header">
        <div>
            <h1 id="admin-comments-heading" class="admin-page-header__title"><?= $this->e($this->t('admin.comments.title')) ?></h1>
            <p class="admin-page-header__subtitle"><?= $this->e($this->t('admin.comments.subtitle')) ?></p>
        </div>
    </header>

    <div class="admin-card">
        <div class="admin-card__header">
            <div class="admin-toolbar admin-toolbar__filters">
                <nav class="admin-status-tabs" aria-label="<?= $this->e($this->t('admin.comments.filter_status')) ?>">
                    <?php foreach ($tabs as $tab): ?>
                        <a
                            class="admin-status-tab"
                            href="<?= $this->e($buildTabUrl($tab['value'])) ?>"
                            <?= $activeStatus === $tab['value'] ? 'aria-current="page"' : '' ?>
                        >
                            <span><?= $this->e($tab['label']) ?></span>
                            <span class="badge badge--neutral"><?= $this->e((string) $tab['count']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <form class="admin-toolbar__filters admin-toolbar__search-form" method="get" action="/admin/comments" role="search">
                    <?php if ($activeStatus !== 'all'): ?>
                        <input type="hidden" name="status" value="<?= $this->e($activeStatus) ?>">
                    <?php endif; ?>
                    <div class="admin-toolbar__search">
                        <label class="sr-only" for="comments-filter-q"><?= $this->e($this->t('action.search')) ?></label>
                        <input
                            id="comments-filter-q"
                            class="form-input"
                            type="search"
                            name="q"
                            value="<?= $this->e($activeQuery) ?>"
                            placeholder="<?= $this->e($this->t('admin.comments.search_placeholder')) ?>"
                        >
                    </div>
                    <button type="submit" class="btn-secondary"><?= $this->e($this->t('action.search')) ?></button>
                    <?php if ($activeQuery !== '' || $activeStatus !== 'all'): ?>
                        <a class="btn-ghost" href="/admin/comments"><?= $this->e($this->t('admin.clear_filters')) ?></a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col"><?= $this->e($this->t('admin.table_author')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_comment')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_title')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_status')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_date')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($commentList === []): ?>
                        <tr>
                            <td class="data-table__empty" colspan="6"><?= $this->e($this->t('admin.comments.empty')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($commentList as $comment): ?>
                            <?php if (!$comment instanceof Comment) { continue; } ?>
                            <tr>
                                <td>
                                    <span class="data-table__title"><?= $this->e($comment->authorName) ?></span>
                                    <span class="comment-author-email"><?= $this->e($comment->authorEmail) ?></span>
                                </td>
                                <td class="comment-excerpt-cell"><?= $this->e($comment->body) ?></td>
                                <td>
                                    <?php if ($comment->postSlug !== null && $comment->postStatus === PostStatus::Published->value): ?>
                                        <a href="/post/<?= $this->e(rawurlencode($comment->postSlug)) ?>">
                                            <?= $this->e($comment->postTitle ?? ('#' . $comment->postId)) ?>
                                        </a>
                                    <?php else: ?>
                                        <span><?= $this->e($comment->postTitle ?? ('#' . $comment->postId)) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge status-pill--<?= $this->e($comment->status->value) ?>">
                                        <?= $this->e($this->t($comment->status->labelKey())) ?>
                                    </span>
                                </td>
                                <td><?= $this->e($this->formatDate($comment->createdAt)) ?></td>
                                <td>
                                    <div class="table-actions">
                                        <?php if ($comment->status !== CommentStatus::Approved): ?>
                                            <form class="inline-form" method="post" action="/admin/comments/<?= $this->e((string) $comment->id) ?>/status">
                                                <?= $this->csrfField() ?>
                                                <input type="hidden" name="status" value="approved">
                                                <input type="hidden" name="return_status" value="<?= $this->e($activeStatus) ?>">
                                                <input type="hidden" name="return_q" value="<?= $this->e($activeQuery) ?>">
                                                <input type="hidden" name="return_page" value="<?= $this->e((string) $currentPage) ?>">
                                                <button type="submit" class="btn-secondary btn-sm"><?= $this->e($this->t('admin.comments.approve')) ?></button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($comment->status !== CommentStatus::Rejected): ?>
                                            <form class="inline-form" method="post" action="/admin/comments/<?= $this->e((string) $comment->id) ?>/status">
                                                <?= $this->csrfField() ?>
                                                <input type="hidden" name="status" value="rejected">
                                                <input type="hidden" name="return_status" value="<?= $this->e($activeStatus) ?>">
                                                <input type="hidden" name="return_q" value="<?= $this->e($activeQuery) ?>">
                                                <input type="hidden" name="return_page" value="<?= $this->e((string) $currentPage) ?>">
                                                <button type="submit" class="btn-ghost btn-sm"><?= $this->e($this->t('admin.comments.reject')) ?></button>
                                            </form>
                                        <?php endif; ?>

                                        <form
                                            class="inline-form"
                                            method="post"
                                            action="/admin/comments/<?= $this->e((string) $comment->id) ?>/delete"
                                            data-confirm="<?= $this->e($this->t('admin.comments.confirm_delete')) ?>"
                                        >
                                            <?= $this->csrfField() ?>
                                            <input type="hidden" name="return_status" value="<?= $this->e($activeStatus) ?>">
                                            <input type="hidden" name="return_q" value="<?= $this->e($activeQuery) ?>">
                                            <input type="hidden" name="return_page" value="<?= $this->e((string) $currentPage) ?>">
                                            <button type="submit" class="btn-danger btn-sm"><?= $this->e($this->t('action.delete')) ?></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?= $this->partial('partials/admin_pagination', [
            'page' => $currentPage,
            'totalPages' => $totalPages ?? 1,
            'totalItems' => $total ?? 0,
            'perPage' => $perPage ?? 20,
            'shownCount' => count($commentList),
            'basePath' => '/admin/comments',
            'queryParams' => $paginationQuery,
        ]) ?>
    </div>
</section>
