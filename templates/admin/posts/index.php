<?php

declare(strict_types=1);

use App\Domain\Entity\Category;
use App\Domain\Entity\Post;
use App\Domain\Entity\User;
use App\Domain\Enum\Locale;
use App\Domain\Enum\PostStatus;

$user = ($currentUser ?? null) instanceof User ? $currentUser : null;
$perms = is_array($userPermissions ?? null) ? $userPermissions : [];
$can = static fn (string $slug): bool => in_array($slug, $perms, true);

$postList = is_array($posts ?? null) ? $posts : [];
$categoryList = is_array($categories ?? null) ? $categories : [];
$activeFilters = is_array($filters ?? null) ? $filters : [
    'q' => '',
    'status' => '',
    'category_id' => '',
    'locale' => '',
];
$hasFilters = ($activeFilters['q'] ?? '') !== ''
    || ($activeFilters['status'] ?? '') !== ''
    || ($activeFilters['category_id'] ?? '') !== ''
    || ($activeFilters['locale'] ?? '') !== '';
?>
<section aria-labelledby="admin-posts-heading">
    <header class="admin-page-header">
        <div>
            <h1 id="admin-posts-heading" class="admin-page-header__title"><?= $this->e($this->t('admin.posts.title')) ?></h1>
            <p class="admin-page-header__subtitle"><?= $this->e($this->t('admin.posts.subtitle')) ?></p>
        </div>

        <?php if ($can('posts.create')): ?>
            <div class="admin-page-header__actions">
                <a class="btn-primary" href="/admin/posts/create"><?= $this->e($this->t('admin.new_post')) ?></a>
            </div>
        <?php endif; ?>
    </header>

    <div class="admin-card">
        <div class="admin-card__header">
            <form class="admin-toolbar admin-toolbar__filters" method="get" action="/admin/posts" role="search">
                <div class="admin-toolbar__search">
                    <label class="sr-only" for="posts-filter-q"><?= $this->e($this->t('action.search')) ?></label>
                    <input
                        id="posts-filter-q"
                        class="form-input"
                        type="search"
                        name="q"
                        value="<?= $this->e($activeFilters['q'] ?? '') ?>"
                        placeholder="<?= $this->e($this->t('admin.posts.search_placeholder')) ?>"
                    >
                </div>

                <label class="sr-only" for="posts-filter-status"><?= $this->e($this->t('admin.table_status')) ?></label>
                <select id="posts-filter-status" class="form-select" name="status" aria-label="<?= $this->e($this->t('admin.table_status')) ?>">
                    <option value=""><?= $this->e($this->t('admin.posts.all_statuses')) ?></option>
                    <?php foreach (PostStatus::cases() as $statusCase): ?>
                        <option value="<?= $this->e($statusCase->value) ?>" <?= ($activeFilters['status'] ?? '') === $statusCase->value ? 'selected' : '' ?>>
                            <?= $this->e($this->t($statusCase->labelKey())) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label class="sr-only" for="posts-filter-category"><?= $this->e($this->t('admin.table_category')) ?></label>
                <select id="posts-filter-category" class="form-select" name="category_id" aria-label="<?= $this->e($this->t('admin.table_category')) ?>">
                    <option value=""><?= $this->e($this->t('blog.all_categories')) ?></option>
                    <?php foreach ($categoryList as $category): ?>
                        <?php if (!$category instanceof Category) { continue; } ?>
                        <option value="<?= $this->e((string) $category->id) ?>" <?= ($activeFilters['category_id'] ?? '') === (string) $category->id ? 'selected' : '' ?>>
                            <?= $this->e($category->name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label class="sr-only" for="posts-filter-locale"><?= $this->e($this->t('admin.table_locale')) ?></label>
                <select id="posts-filter-locale" class="form-select" name="locale" aria-label="<?= $this->e($this->t('admin.table_locale')) ?>">
                    <option value=""><?= $this->e($this->t('admin.posts.all_locales')) ?></option>
                    <?php foreach (Locale::cases() as $localeCase): ?>
                        <option value="<?= $this->e($localeCase->value) ?>" <?= ($activeFilters['locale'] ?? '') === $localeCase->value ? 'selected' : '' ?>>
                            <?= $this->e($localeCase->label()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn-secondary"><?= $this->e($this->t('action.filter')) ?></button>

                <?php if ($hasFilters): ?>
                    <a class="btn-ghost" href="/admin/posts"><?= $this->e($this->t('admin.clear_filters')) ?></a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col"><?= $this->e($this->t('admin.table_title')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_category')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_author')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_status')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_locale')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_date')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($postList === []): ?>
                        <tr>
                            <td class="data-table__empty" colspan="7"><?= $this->e($this->t('admin.posts.empty')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($postList as $post): ?>
                            <?php if (!$post instanceof Post) { continue; } ?>
                            <?php
                            $canEdit = $can('posts.edit_any') || ($can('posts.edit_own') && $user !== null && $post->authorId === $user->id);
                            $canDelete = $can('posts.delete_any') || ($can('posts.delete_own') && $user !== null && $post->authorId === $user->id);
                            $thumbSrc = $post->coverImagePath ?? '/assets/img/covers/cover-01.svg';
                            ?>
                            <tr>
                                <td>
                                    <div class="table-title-cell">
                                        <img class="table-thumb" src="<?= $this->e($thumbSrc) ?>" alt="" width="48" height="32" loading="lazy">
                                        <div class="table-title-stack">
                                            <span class="data-table__title">
                                                <?= $this->e($post->title) ?>
                                                <?php if ($post->isFeatured): ?>
                                                    <span class="badge badge--primary"><?= $this->e($this->t('admin.posts.featured_badge')) ?></span>
                                                <?php endif; ?>
                                            </span>
                                            <code class="slug-code"><?= $this->e($post->slug) ?></code>
                                        </div>
                                    </div>
                                </td>
                                <td><?= $this->e($post->categoryName ?? '—') ?></td>
                                <td><?= $this->e($post->authorName ?? '—') ?></td>
                                <td>
                                    <span class="badge status-pill--<?= $this->e($post->status->value) ?>">
                                        <?= $this->e($this->t($post->status->labelKey())) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge--neutral"><?= $this->e($post->locale->shortLabel()) ?></span>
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

                                        <?php if ($canDelete): ?>
                                            <form
                                                class="inline-form"
                                                method="post"
                                                action="/admin/posts/<?= $this->e((string) $post->id) ?>/delete"
                                                data-confirm="<?= $this->e($this->t('admin.posts.confirm_delete', ['title' => $post->title])) ?>"
                                            >
                                                <?= $this->csrfField() ?>
                                                <button type="submit" class="btn-danger btn-sm"><?= $this->e($this->t('action.delete')) ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?= $this->partial('partials/admin_pagination', [
            'page' => $page ?? 1,
            'totalPages' => $totalPages ?? 1,
            'totalItems' => $total ?? 0,
            'perPage' => $perPage ?? 15,
            'shownCount' => count($postList),
            'basePath' => '/admin/posts',
            'queryParams' => $activeFilters,
        ]) ?>
    </div>
</section>
