<?php

declare(strict_types=1);

use App\Domain\Entity\Post;

/** @var Post $post */
$coverPath = $post->coverImagePath ?? '/assets/img/covers/cover-01.svg';
$avatarPath = $post->authorAvatarPath ?? '/assets/img/avatars/avatar-01.svg';
$categorySlug = $post->categorySlug ?? 'general';
$categoryName = $post->categoryName ?? '';
$authorName = $post->authorName ?? '';
$publishedDate = $post->publishedAt ?? $post->createdAt;
?>
<article class="post-card">
    <div class="post-card__media">
        <img
            src="<?= $this->e($coverPath) ?>"
            alt="<?= $this->e($post->title) ?>"
            width="800"
            height="500"
            loading="lazy"
        >
    </div>

    <?php if ($categoryName !== ''): ?>
        <a class="post-card__category" href="/category/<?= $this->e(rawurlencode($categorySlug)) ?>">
            <?= $this->e($categoryName) ?>
        </a>
    <?php endif; ?>

    <h2 class="post-card__title">
        <a class="post-card__title-link" href="/post/<?= $this->e(rawurlencode($post->slug)) ?>">
            <span><?= $this->e($post->title) ?></span>
            <svg class="post-card__arrow" width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M7 17L17 7M17 7H7M17 7V17" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>
    </h2>

    <p class="post-card__excerpt"><?= $this->e($post->excerpt) ?></p>

    <footer class="post-card__footer">
        <img
            class="post-card__avatar"
            src="<?= $this->e($avatarPath) ?>"
            alt=""
            width="40"
            height="40"
            loading="lazy"
        >
        <div>
            <a class="post-card__author-name" href="/author/<?= $this->e((string) $post->authorId) ?>">
                <?= $this->e($authorName) ?>
            </a>
            <time class="post-card__date" datetime="<?= $this->e($publishedDate->format('Y-m-d')) ?>">
                <?= $this->e($this->formatDate($publishedDate)) ?>
            </time>
        </div>
    </footer>
</article>
