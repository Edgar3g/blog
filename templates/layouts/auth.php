<?php

declare(strict_types=1);

$settings = is_array($siteSettings ?? null) ? $siteSettings : [];
$siteName = (string) ($settings['siteName'] ?? $this->t('app.name'));
$resolvedTitle = (string) ($pageTitle ?? $siteName);
$showRibbons = (bool) ($settings['showRibbons'] ?? true);
?>
<!DOCTYPE html>
<html lang="<?= $this->e($this->locale()->value) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->e($resolvedTitle) ?></title>
    <link rel="stylesheet" href="/assets/css/tokens.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
    <script src="/assets/js/admin.js" defer></script>
    <script src="/assets/js/form-validation.js" defer></script>
</head>
<body>
    <a class="skip-link" href="#main-content"><?= $this->e($this->t('nav.skip_to_content')) ?></a>
    <div class="auth-stage">
        <?php if ($showRibbons): ?>
            <div class="auth-ribbons" aria-hidden="true">
                <span class="ribbon ribbon--1"></span>
                <span class="ribbon ribbon--2"></span>
                <span class="ribbon ribbon--3"></span>
            </div>
        <?php endif; ?>

        <header class="auth-header">
            <a class="brand" href="/">
                <svg class="brand__mark" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                    <rect width="32" height="32" rx="8" fill="#7F56D9"/>
                    <circle cx="16" cy="16" r="7" fill="#FFFFFF"/>
                    <circle cx="16" cy="16" r="3" fill="#6941C6"/>
                </svg>
                <span><?= $this->e($siteName) ?></span>
            </a>

            <?= $this->partial('partials/lang_switcher', ['currentUri' => $currentUri ?? '/login']) ?>
        </header>

        <main id="main-content" class="auth-main" tabindex="-1">
            <?= $this->partial('partials/flash', ['flashes' => $flashes ?? []]) ?>
            <?= $content ?>
        </main>

        <footer class="auth-footer">
            <a class="btn-ghost btn-sm" href="/">← <?= $this->e($this->t('blog.back_to_blog')) ?></a>
        </footer>
    </div>
</body>
</html>
