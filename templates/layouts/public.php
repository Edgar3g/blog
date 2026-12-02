<?php

declare(strict_types=1);

$settings = is_array($siteSettings ?? null) ? $siteSettings : [];
$siteName = (string) ($settings['siteName'] ?? $this->t('app.name'));
$metaDesc = trim((string) ($metaDescription ?? $settings['seoDescription'] ?? ''));
$ogImg = trim((string) ($ogImage ?? $settings['seoOgImage'] ?? ''));
$resolvedTitle = (string) ($pageTitle ?? $siteName);
?>
<!DOCTYPE html>
<html lang="<?= $this->e($this->locale()->value) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->e($resolvedTitle) ?></title>
    <?php if ($metaDesc !== ''): ?>
        <meta name="description" content="<?= $this->e($metaDesc) ?>">
    <?php endif; ?>
    <meta property="og:title" content="<?= $this->e($resolvedTitle) ?>">
    <?php if ($metaDesc !== ''): ?>
        <meta property="og:description" content="<?= $this->e($metaDesc) ?>">
    <?php endif; ?>
    <?php if ($ogImg !== ''): ?>
        <meta property="og:image" content="<?= $this->e($ogImg) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="/assets/css/tokens.css">
    <link rel="stylesheet" href="/assets/css/public.css">
    <script src="/assets/js/blog.js" defer></script>
    <script src="/assets/js/form-validation.js" defer></script>
</head>
<body>
    <a class="skip-link" href="#main-content"><?= $this->e($this->t('nav.skip_to_content')) ?></a>
    <?= $this->partial('partials/header') ?>
    <?= $this->partial('partials/flash', ['flashes' => $flashes ?? []]) ?>
    <main id="main-content" tabindex="-1">
        <?= $content ?>
    </main>
    <?= $this->partial('partials/footer') ?>
</body>
</html>
