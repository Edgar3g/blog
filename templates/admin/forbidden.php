<?php

declare(strict_types=1);

$canAdmin = (bool) ($canAccessAdmin ?? false);
$code = (int) ($statusCode ?? 403);
?>
<?php if ($canAdmin): ?>
    <section class="admin-card admin-card__body admin-forbidden-card" aria-labelledby="forbidden-heading">
        <span class="badge badge--error"><?= $this->e((string) $code) ?></span>
        <h1 id="forbidden-heading" class="admin-page-header__title"><?= $this->e($errorTitle ?? $this->t('error.forbidden_title')) ?></h1>
        <p class="admin-page-header__subtitle"><?= $this->e($errorMessage ?? $this->t('error.forbidden_message')) ?></p>
        <div class="admin-forbidden-card__actions">
            <a class="btn-primary" href="/admin"><?= $this->e($this->t('admin.back_to_dashboard')) ?></a>
            <a class="btn-secondary" href="/"><?= $this->e($this->t('blog.back_to_blog')) ?></a>
        </div>
    </section>
<?php else: ?>
    <section class="error-section" aria-labelledby="forbidden-heading">
        <div class="error-card">
            <span class="error-card__badge"><?= $this->e((string) $code) ?></span>
            <h1 id="forbidden-heading" class="error-card__title"><?= $this->e($errorTitle ?? $this->t('error.forbidden_title')) ?></h1>
            <p class="error-card__message"><?= $this->e($errorMessage ?? $this->t('error.forbidden_message')) ?></p>
            <a class="btn-primary" href="/"><?= $this->e($this->t('blog.back_to_blog')) ?></a>
        </div>
    </section>
<?php endif; ?>
