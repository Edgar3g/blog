<?php

declare(strict_types=1);

use App\Domain\Entity\Comment;
use App\Domain\Entity\Post;

/** @var Post $post */
/** @var list<Post> $relatedPosts */
/** @var list<Comment> $approvedComments */
$publishedDate = $post->publishedAt ?? $post->createdAt;
$avatarPath = $post->authorAvatarPath ?? '/assets/img/avatars/avatar-01.svg';
$errors = is_array($commentErrors ?? null) ? $commentErrors : [];
$old = is_array($commentOld ?? null) ? $commentOld : [];
?>
<article class="article-page">
    <header class="article-header">
        <nav class="breadcrumb" aria-label="<?= $this->e($this->t('nav.breadcrumb')) ?>">
            <a href="/">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M12.6667 8H3.33333M3.33333 8L8 12.6667M3.33333 8L8 3.33333" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span><?= $this->e($this->t('blog.back_to_blog')) ?></span>
            </a>
        </nav>

        <div class="article-meta">
            <?php if ($post->categoryName !== null && $post->categorySlug !== null): ?>
                <a class="article-category-pill" href="/category/<?= $this->e(rawurlencode($post->categorySlug)) ?>">
                    <?= $this->e($post->categoryName) ?>
                </a>
            <?php endif; ?>
            <time datetime="<?= $this->e($publishedDate->format('Y-m-d')) ?>">
                <?= $this->e($this->t('blog.published_on', ['date' => $this->formatDate($publishedDate)])) ?>
            </time>
            <span>&middot;</span>
            <span><?= $this->e($this->t('blog.read_time', ['minutes' => $readTime ?? 1])) ?></span>
        </div>

        <h1 class="article-title"><?= $this->e($post->title) ?></h1>
        <p class="article-excerpt"><?= $this->e($post->excerpt) ?></p>

        <div class="article-author-bar">
            <div class="article-author-bar__person">
                <img
                    class="article-author-bar__avatar"
                    src="<?= $this->e($avatarPath) ?>"
                    alt=""
                    width="48"
                    height="48"
                >
                <div>
                    <a class="article-author-bar__name" href="/author/<?= $this->e((string) $post->authorId) ?>">
                        <?= $this->e($post->authorName ?? '') ?>
                    </a>
                    <?php if ($post->authorBio !== ''): ?>
                        <p class="article-author-bar__bio"><?= $this->e($post->authorBio) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <button
                    type="button"
                    class="btn-secondary"
                    data-copy-link
                    data-copy-url="<?= $this->e($canonicalUrl ?? '') ?>"
                    data-copied-label="<?= $this->e($this->t('blog.link_copied')) ?>"
                ><?= $this->e($this->t('blog.copy_link')) ?></button>
                <span class="sr-only" aria-live="polite" data-copy-status></span>
            </div>
        </div>
    </header>

    <?php if ($post->coverImagePath !== null): ?>
        <figure class="article-cover">
            <img
                src="<?= $this->e($post->coverImagePath) ?>"
                alt="<?= $this->e($post->title) ?>"
                width="800"
                height="500"
            >
        </figure>
    <?php endif; ?>

    <div class="prose">
        <?= $sanitizedContent ?? '' ?>
    </div>

    <?php if ($post->tags !== []): ?>
        <div class="article-tags">
            <span class="article-tags__label"><?= $this->e($this->t('blog.tags')) ?>:</span>
            <ul class="tag-list">
                <?php foreach ($post->tags as $tag): ?>
                    <li>
                        <a class="tag-pill" href="/tag/<?= $this->e(rawurlencode($tag->slug)) ?>">
                            <?= $this->e($tag->name) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <section id="comments" class="comments-section" aria-labelledby="comments-heading">
        <h2 id="comments-heading" class="comments-section__title">
            <?= $this->e($this->t('comment.section_title', ['count' => count($approvedComments)])) ?>
        </h2>

        <?php if (!empty($commentsEnabled)): ?>
            <?php if ($approvedComments === []): ?>
                <p class="comments-section__empty"><?= $this->e($this->t('comment.none_yet')) ?></p>
            <?php else: ?>
                <div class="comment-list">
                    <?php foreach ($approvedComments as $comment): ?>
                        <article class="comment-card">
                            <header class="comment-card__header">
                                <span class="comment-card__author"><?= $this->e($comment->authorName) ?></span>
                                <time class="comment-card__date" datetime="<?= $this->e($comment->createdAt->format('Y-m-d')) ?>">
                                    <?= $this->e($this->formatDate($comment->createdAt)) ?>
                                </time>
                            </header>
                            <p class="comment-card__body"><?= $this->e($comment->body) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form
                id="comment-form"
                class="comment-form"
                method="post"
                action="/post/<?= $this->e(rawurlencode($post->slug)) ?>/comments"
            >
                <?= $this->csrfField() ?>
                <h3 class="comment-form__title"><?= $this->e($this->t('comment.leave_comment')) ?></h3>

                <div class="comment-form__grid">
                    <div class="comment-form__grid comment-form__grid--two">
                        <div class="form-field">
                            <label for="comment-author-name"><?= $this->e($this->t('comment.name_label')) ?></label>
                            <input
                                id="comment-author-name"
                                type="text"
                                name="author_name"
                                maxlength="150"
                                required
                                value="<?= $this->e($old['author_name'] ?? '') ?>"
                                placeholder="<?= $this->e($this->t('comment.name_placeholder')) ?>"
                            >
                            <?php if (isset($errors['author_name'])): ?>
                                <p class="field-error"><?= $this->e($errors['author_name']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="form-field">
                            <label for="comment-author-email"><?= $this->e($this->t('comment.email_label')) ?></label>
                            <input
                                id="comment-author-email"
                                type="email"
                                name="author_email"
                                maxlength="255"
                                required
                                value="<?= $this->e($old['author_email'] ?? '') ?>"
                                placeholder="<?= $this->e($this->t('comment.email_placeholder')) ?>"
                            >
                            <p class="field-hint"><?= $this->e($this->t('comment.email_hint')) ?></p>
                            <?php if (isset($errors['author_email'])): ?>
                                <p class="field-error"><?= $this->e($errors['author_email']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="comment-body"><?= $this->e($this->t('comment.body_label')) ?></label>
                        <textarea
                            id="comment-body"
                            name="body"
                            rows="4"
                            minlength="3"
                            maxlength="2000"
                            required
                            placeholder="<?= $this->e($this->t('comment.body_placeholder')) ?>"
                        ><?= $this->e($old['body'] ?? '') ?></textarea>
                        <?php if (isset($errors['body'])): ?>
                            <p class="field-error"><?= $this->e($errors['body']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <button type="submit" class="btn-primary">
                            <?= $this->e($this->t('comment.submit_button')) ?>
                        </button>
                    </div>
                </div>
            </form>
        <?php else: ?>
            <p class="comments-section__closed"><?= $this->e($this->t('comment.disabled')) ?></p>
        <?php endif; ?>
    </section>

    <?php if ($relatedPosts !== []): ?>
        <section class="related-posts" aria-labelledby="related-heading">
            <h2 id="related-heading" class="related-posts__title"><?= $this->e($this->t('blog.related_posts')) ?></h2>
            <div class="post-grid">
                <?php foreach ($relatedPosts as $related): ?>
                    <?= $this->partial('partials/post_card', ['post' => $related]) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</article>
