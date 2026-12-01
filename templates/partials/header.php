<?php

declare(strict_types=1);

use App\Domain\Entity\Category;
use App\Domain\Entity\User;

$settings = is_array($siteSettings ?? null) ? $siteSettings : [];
$siteName = (string) ($settings['siteName'] ?? $this->t('app.name'));
$categoriesList = is_array($navCategories ?? null) ? $navCategories : [];
$currentPath = is_string($currentUri ?? null) ? (string) (parse_url($currentUri, PHP_URL_PATH) ?: '/') : '/';
$user = ($currentUser ?? null) instanceof User ? $currentUser : null;
$canAdmin = (bool) ($canAccessAdmin ?? ($user !== null && $user->hasPermission('admin.access')));
$showAuth = (bool) ($showAuthLinks ?? false);

$topCategories = [];
foreach ($categoriesList as $item) {
    if (is_array($item) && ($item['category'] ?? null) instanceof Category) {
        $topCategories[] = $item['category'];
    } elseif ($item instanceof Category) {
        $topCategories[] = $item;
    }
    if (count($topCategories) >= 4) {
        break;
    }
}
?>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="/">
            <svg class="brand__mark" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <rect width="32" height="32" rx="8" fill="#7F56D9"/>
                <circle cx="16" cy="16" r="7" fill="#FFFFFF"/>
                <circle cx="16" cy="16" r="3" fill="#6941C6"/>
            </svg>
            <span><?= $this->e($siteName) ?></span>
        </a>

        <nav class="primary-nav" aria-label="<?= $this->e($this->t('nav.primary_navigation')) ?>">
            <a class="primary-nav__link" href="/" <?= $currentPath === '/' ? 'aria-current="page"' : '' ?>>
                <?= $this->e($this->t('nav.blog')) ?>
            </a>
            <?php foreach ($topCategories as $cat): ?>
                <?php $catHref = '/category/' . rawurlencode($cat->slug); ?>
                <a class="primary-nav__link" href="<?= $this->e($catHref) ?>" <?= $currentPath === $catHref ? 'aria-current="page"' : '' ?>>
                    <?= $this->e($cat->name) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="header-actions">
            <?= $this->partial('partials/lang_switcher', ['currentUri' => $currentUri ?? '/']) ?>
            <?php if ($user !== null): ?>
                <?php if ($canAdmin): ?>
                    <a class="btn-secondary" href="/admin"><?= $this->e($this->t('nav.admin')) ?></a>
                <?php endif; ?>
                <form method="post" action="/logout" class="header-logout-form">
                    <?= $this->csrfField() ?>
                    <button type="submit" class="btn-secondary"><?= $this->e($this->t('nav.logout')) ?></button>
                </form>
            <?php elseif ($showAuth): ?>
                <a class="btn-secondary" href="/login"><?= $this->e($this->t('nav.login')) ?></a>
            <?php endif; ?>
        </div>

        <button
            type="button"
            class="nav-toggle"
            data-nav-toggle
            aria-expanded="false"
            aria-controls="mobile-nav-drawer"
            aria-label="<?= $this->e($this->t('nav.menu_toggle')) ?>"
        >
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M3 12H21M3 6H21M3 18H21" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </button>
    </div>

    <div id="mobile-nav-drawer" class="mobile-drawer" hidden>
        <nav class="mobile-drawer__nav" aria-label="<?= $this->e($this->t('nav.mobile_navigation')) ?>">
            <a class="mobile-drawer__link" href="/" <?= $currentPath === '/' ? 'aria-current="page"' : '' ?>>
                <?= $this->e($this->t('nav.blog')) ?>
            </a>
            <?php foreach ($topCategories as $cat): ?>
                <?php $catHref = '/category/' . rawurlencode($cat->slug); ?>
                <a class="mobile-drawer__link" href="<?= $this->e($catHref) ?>" <?= $currentPath === $catHref ? 'aria-current="page"' : '' ?>>
                    <?= $this->e($cat->name) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="mobile-drawer__footer">
            <?= $this->partial('partials/lang_switcher', ['currentUri' => $currentUri ?? '/']) ?>
            <?php if ($user !== null): ?>
                <?php if ($canAdmin): ?>
                    <a class="btn-secondary" href="/admin"><?= $this->e($this->t('nav.admin')) ?></a>
                <?php endif; ?>
                <form method="post" action="/logout" class="header-logout-form">
                    <?= $this->csrfField() ?>
                    <button type="submit" class="btn-secondary"><?= $this->e($this->t('nav.logout')) ?></button>
                </form>
            <?php elseif ($showAuth): ?>
                <a class="btn-secondary" href="/login"><?= $this->e($this->t('nav.login')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</header>
