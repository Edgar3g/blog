<?php

declare(strict_types=1);

use App\Domain\Entity\Category;
use App\Domain\Entity\Post;
use App\Domain\Entity\Tag;
use App\Domain\Entity\User;

/** @var list<Post> $posts */
/** @var list<array{category: Category, postCount: int}> $categoriesWithCounts */
$isArchiveFilter = ($activeCategory ?? null) instanceof Category
    || ($activeTag ?? null) instanceof Tag
    || ($activeAuthor ?? null) instanceof User;
$hasSearch = trim((string) ($searchQuery ?? '')) !== '';
$shownCount = count($posts);
?>
<div class="blog-stage">
    <?php if (!empty($showRibbons)): ?>
        <div class="hero-ribbons" aria-hidden="true">
            <span class="ribbon ribbon--1"></span>
            <span class="ribbon ribbon--2"></span>
            <span class="ribbon ribbon--3"></span>
        </div>
    <?php endif; ?>

    <section class="hero" aria-labelledby="hero-heading">
        <p class="hero__badge"><?= $this->e($badgeText ?? $this->t('blog.badge')) ?></p>
        <h1 id="hero-heading" class="hero__title"><?= $this->e($heroTitle ?? $this->t('blog.hero_title')) ?></h1>
        <p class="hero__subtitle"><?= $this->e($heroSubtitle ?? $this->t('blog.hero_subtitle')) ?></p>

        <form class="hero__search" method="get" action="<?= $this->e($searchAction ?? '/') ?>" role="search">
            <label class="sr-only" for="blog-search"><?= $this->e($this->t('blog.search_label')) ?></label>
            <div class="search-field">
                <svg class="search-field__icon" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M17.5 17.5L13.875 13.875M15.8333 9.16667C15.8333 12.8486 12.8486 15.8333 9.16667 15.8333C5.48477 15.8333 2.5 12.8486 2.5 9.16667C2.5 5.48477 5.48477 2.5 9.16667 2.5C12.8486 2.5 15.8333 5.48477 15.8333 9.16667Z" stroke="currentColor" stroke-width="1.67" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <input
                    id="blog-search"
                    class="search-field__input"
                    type="search"
                    name="q"
                    value="<?= $this->e($searchQuery ?? '') ?>"
                    placeholder="<?= $this->e($this->t('blog.search_placeholder')) ?>"
                >
            </div>
        </form>
    </section>

    <nav class="filter-pills" aria-label="<?= $this->e($this->t('blog.filter_by_category')) ?>">
        <a
            class="filter-pill"
            href="/"
            <?= !$isArchiveFilter ? 'aria-current="page"' : '' ?>
        ><?= $this->e($this->t('blog.all_categories')) ?></a>
        <?php foreach ($categoriesWithCounts as $item): ?>
            <?php $cat = $item['category']; ?>
            <?php $isCurrent = ($activeCategory ?? null) instanceof Category && $activeCategory->id === $cat->id; ?>
            <a
                class="filter-pill"
                href="/category/<?= $this->e(rawurlencode($cat->slug)) ?>"
                <?= $isCurrent ? 'aria-current="page"' : '' ?>
            ><?= $this->e($cat->name) ?></a>
        <?php endforeach; ?>
    </nav>

    <section class="posts-section" aria-label="<?= $this->e($this->t('nav.blog')) ?>">
        <?php if ($hasSearch): ?>
            <div class="search-summary">
                <div class="search-summary__meta">
                    <span><?= $this->e($this->t('blog.search_results_for', ['query' => $searchQuery])) ?></span>
                    <span>
                        <?= $this->e($this->t(
                            $totalPosts === 1 ? 'blog.result_count_singular' : 'blog.results_count',
                            ['count' => $totalPosts]
                        )) ?>
                    </span>
                </div>
                <a class="btn-secondary" href="<?= $this->e($clearSearchUrl ?? '/') ?>">
                    <?= $this->e($this->t('blog.clear_search')) ?>
                </a>
            </div>
        <?php endif; ?>

        <?php if ($posts === []): ?>
            <div class="empty-state">
                <h2 class="empty-state__title">
                    <?= $this->e($hasSearch ? $this->t('blog.no_results') : $this->t('blog.no_posts_yet')) ?>
                </h2>
                <p class="empty-state__message">
                    <?= $this->e($this->t('blog.hero_subtitle')) ?>
                </p>
                <a class="btn-secondary" href="<?= $this->e($hasSearch ? ($clearSearchUrl ?? '/') : '/') ?>">
                    <?= $this->e($hasSearch ? $this->t('blog.clear_search') : $this->t('blog.back_to_blog')) ?>
                </a>
            </div>
        <?php else: ?>
            <div id="post-grid" class="post-grid">
                <?php foreach ($posts as $post): ?>
                    <?= $this->partial('partials/post_card', ['post' => $post]) ?>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($hasMore)): ?>
                <div id="load-more-wrap" class="load-more-wrap">
                    <a
                        id="load-more-btn"
                        class="btn-load-more"
                        href="<?= $this->e($nextPageUrl ?? '/') ?>"
                        data-load-more
                        data-next-page="<?= $this->e((string) ($nextPage ?? 2)) ?>"
                        data-loading-label="<?= $this->e($this->t('blog.loading')) ?>"
                    >
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M10 4.16669V15.8334M10 15.8334L15.8333 10M10 15.8334L4.16667 10" stroke="currentColor" stroke-width="1.67" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span data-load-more-label><?= $this->e($this->t('blog.load_more')) ?></span>
                    </a>
                </div>
            <?php endif; ?>

            <div class="pagination-meta">
                <span><?= $this->e($this->t('blog.showing_count', ['shown' => $shownCount, 'total' => $totalPosts])) ?></span>
                <?php if (!empty($previousPageUrl)): ?>
                    <a class="btn-secondary" href="<?= $this->e($previousPageUrl) ?>">
                        <?= $this->e($this->t('blog.previous_page')) ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
