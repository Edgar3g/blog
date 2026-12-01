<?php

declare(strict_types=1);
?>
<section class="error-section" aria-labelledby="error-heading">
    <div class="error-card">
        <span class="error-card__badge"><?= $this->e((string) ($statusCode ?? 500)) ?></span>
        <h1 id="error-heading" class="error-card__title">
            <?= $this->e($errorTitle ?? $this->t('error.server_error_title')) ?>
        </h1>
        <p class="error-card__message">
            <?= $this->e($errorMessage ?? $this->t('error.server_error_message')) ?>
        </p>
        <a class="btn-primary" href="/"><?= $this->e($this->t('blog.back_to_blog')) ?></a>
    </div>
</section>
