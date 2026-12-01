<?php

declare(strict_types=1);
?>
<section class="error-section" aria-labelledby="not-found-heading">
    <div class="error-card">
        <span class="error-card__badge">404</span>
        <h1 id="not-found-heading" class="error-card__title">
            <?= $this->e($errorTitle ?? $this->t('error.not_found_title')) ?>
        </h1>
        <p class="error-card__message">
            <?= $this->e($errorMessage ?? $this->t('error.not_found_message')) ?>
        </p>
        <a class="btn-primary" href="/"><?= $this->e($this->t('blog.back_to_blog')) ?></a>
    </div>
</section>
