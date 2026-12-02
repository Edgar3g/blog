<?php

declare(strict_types=1);

use App\Domain\Entity\Post;
use App\Domain\Entity\User;
use App\Domain\Enum\PostStatus;

$user = ($currentUser ?? null) instanceof User ? $currentUser : null;
$perms = is_array($userPermissions ?? null) ? $userPermissions : [];
$can = static fn (string $slug): bool => in_array($slug, $perms, true);
$kpi = is_array($stats ?? null) ? $stats : [];
$postsList = is_array($recentPosts ?? null) ? $recentPosts : [];
?>
<section aria-labelledby="dashboard-heading">
    <header class="admin-page-header">
        <div>
            <h1 id="dashboard-heading" class="admin-page-header__title">
                <?= $this->e($this->t('admin.dashboard_welcome', ['name' => $user?->name ?? ''])) ?>
            </h1>
            <p class="admin-page-header__subtitle"><?= $this->e($this->t('admin.dashboard_subtitle')) ?></p>
        </div>

        <div class="admin-page-header__actions" role="group" aria-label="<?= $this->e($this->t('admin.quick_actions')) ?>">
            <?php if ($can('posts.create')): ?>
                <a class="btn-primary" href="/admin/posts/create"><?= $this->e($this->t('admin.new_post')) ?></a>
            <?php endif; ?>
            <?php if ($can('users.manage')): ?>
                <a class="btn-secondary" href="/admin/users"><?= $this->e($this->t('admin.manage_users')) ?></a>
            <?php endif; ?>
            <?php if ($can('roles.manage')): ?>
                <a class="btn-secondary" href="/admin/roles"><?= $this->e($this->t('admin.roles')) ?></a>
            <?php endif; ?>
            <?php if ($can('settings.manage')): ?>
                <a class="btn-secondary" href="/admin/settings"><?= $this->e($this->t('admin.site_settings')) ?></a>
            <?php endif; ?>
        </div>
    </header>

    <div class="kpi-grid">
        <article class="kpi-card">
            <p class="kpi-card__label"><?= $this->e($this->t('admin.kpi_total_posts')) ?></p>
            <p class="kpi-card__value"><?= $this->e((string) ($kpi['totalPosts'] ?? 0)) ?></p>
            <p class="kpi-card__meta">
                <?= $this->e($this->t('admin.kpi_posts_breakdown', [
                    'published' => (int) ($kpi['publishedPosts'] ?? 0),
                    'draft' => (int) ($kpi['draftPosts'] ?? 0),
                ])) ?>
            </p>
        </article>

        <article class="kpi-card">
            <p class="kpi-card__label"><?= $this->e($this->t('admin.kpi_categories')) ?></p>
            <p class="kpi-card__value"><?= $this->e((string) ($kpi['totalCategories'] ?? 0)) ?></p>
            <p class="kpi-card__meta"><?= $this->e($this->t('admin.kpi_categories_hint')) ?></p>
        </article>

        <article class="kpi-card">
            <p class="kpi-card__label"><?= $this->e($this->t('admin.kpi_users')) ?></p>
            <p class="kpi-card__value"><?= $this->e((string) ($kpi['totalUsers'] ?? 0)) ?></p>
            <p class="kpi-card__meta"><?= $this->e($this->t('admin.kpi_users_hint')) ?></p>
        </article>

        <article class="kpi-card">
            <p class="kpi-card__label"><?= $this->e($this->t('admin.kpi_comments')) ?></p>
            <p class="kpi-card__value"><?= $this->e((string) ($kpi['totalComments'] ?? 0)) ?></p>
            <p class="kpi-card__meta">
                <?= $this->e($this->t('admin.kpi_comments_pending', [
                    'pending' => (int) ($kpi['pendingComments'] ?? 0),
                ])) ?>
            </p>
        </article>
    </div>

    <section class="admin-card" aria-labelledby="recent-posts-heading">
        <div class="admin-card__header">
            <h2 id="recent-posts-heading" class="admin-card__title"><?= $this->e($this->t('admin.recent_posts')) ?></h2>
            <?php if ($can('posts.create') || $can('posts.edit_own') || $can('posts.edit_any') || $can('posts.publish') || $can('posts.delete_own') || $can('posts.delete_any')): ?>
                <a class="btn-secondary btn-sm" href="/admin/posts"><?= $this->e($this->t('admin.view_all_posts')) ?></a>
            <?php endif; ?>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col"><?= $this->e($this->t('admin.table_title')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_category')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_author')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_status')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_date')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($postsList === []): ?>
                        <tr>
                            <td class="data-table__empty" colspan="6"><?= $this->e($this->t('admin.recent_posts_empty')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($postsList as $post): ?>
                            <?php if (!$post instanceof Post) { continue; } ?>
                            <?php $canEdit = $can('posts.edit_any') || ($can('posts.edit_own') && $user !== null && $post->authorId === $user->id); ?>
                            <tr>
                                <td class="data-table__title"><?= $this->e($post->title) ?></td>
                                <td><?= $this->e($post->categoryName ?? '—') ?></td>
                                <td><?= $this->e($post->authorName ?? '—') ?></td>
                                <td>
                                    <span class="badge status-pill--<?= $this->e($post->status->value) ?>">
                                        <?= $this->e($this->t($post->status->labelKey())) ?>
                                    </span>
                                </td>
                                <td><?= $this->e($this->formatDate($post->updatedAt)) ?></td>
                                <td>
                                    <div class="table-actions">
                                        <?php if ($post->status === PostStatus::Published): ?>
                                            <a class="btn-ghost btn-sm" href="/post/<?= $this->e(rawurlencode($post->slug)) ?>">
                                                <?= $this->e($this->t('action.view')) ?>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($canEdit): ?>
                                            <a class="btn-secondary btn-sm" href="/admin/posts/<?= $this->e((string) $post->id) ?>/edit">
                                                <?= $this->e($this->t('action.edit')) ?>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</section>
