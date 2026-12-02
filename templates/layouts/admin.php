<?php

declare(strict_types=1);

use App\Domain\Entity\User;

$settings = is_array($siteSettings ?? null) ? $siteSettings : [];
$siteName = (string) ($settings['siteName'] ?? $this->t('app.name'));
$resolvedTitle = (string) ($pageTitle ?? $this->t('admin.dashboard') . ' — ' . $siteName);
$currentPath = is_string($currentUri ?? null) ? (string) (parse_url($currentUri, PHP_URL_PATH) ?: '/admin') : '/admin';
$user = ($currentUser ?? null) instanceof User ? $currentUser : null;
$perms = is_array($userPermissions ?? null) ? $userPermissions : [];
$canAny = static fn (array $slugs): bool => array_intersect($slugs, $perms) !== [];
$avatarSrc = ($user !== null && $user->avatarPath !== null) ? $user->avatarPath : '/assets/img/avatars/avatar-01.svg';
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
    <a class="skip-link" href="#admin-main"><?= $this->e($this->t('nav.skip_to_content')) ?></a>

    <div class="admin-shell">
        <div class="admin-backdrop" data-sidebar-backdrop hidden></div>

        <aside id="admin-sidebar" class="admin-sidebar">
            <div class="admin-sidebar__header">
                <a class="brand" href="/admin">
                    <svg class="brand__mark" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                        <rect width="32" height="32" rx="8" fill="#7F56D9"/>
                        <circle cx="16" cy="16" r="7" fill="#FFFFFF"/>
                        <circle cx="16" cy="16" r="3" fill="#6941C6"/>
                    </svg>
                    <span><?= $this->e($siteName) ?></span>
                </a>
                <span class="badge badge--primary"><?= $this->e($this->t('admin.panel_label')) ?></span>
                <button
                    type="button"
                    class="admin-sidebar__close"
                    data-sidebar-close
                    aria-label="<?= $this->e($this->t('admin.close_sidebar')) ?>"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M18 6L6 18M6 6L18 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>

            <nav class="admin-nav" aria-label="<?= $this->e($this->t('admin.sidebar_nav')) ?>">
                <?php if ($canAny(['admin.access'])): ?>
                    <a class="admin-nav__link" href="/admin" <?= $currentPath === '/admin' ? 'aria-current="page"' : '' ?>>
                        <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M3 13H10V3H3V13ZM3 21H10V15H3V21ZM14 21H21V11H14V21ZM14 3V9H21V3H14Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                        </svg>
                        <span><?= $this->e($this->t('admin.dashboard')) ?></span>
                    </a>
                <?php endif; ?>

                <?php if ($canAny(['posts.create', 'posts.edit_own', 'posts.edit_any', 'posts.publish', 'posts.delete_own', 'posts.delete_any'])): ?>
                    <a class="admin-nav__link" href="/admin/posts" <?= str_starts_with($currentPath, '/admin/posts') ? 'aria-current="page"' : '' ?>>
                        <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M14 2H6C4.89543 2 4 2.89543 4 4V20C4 21.1046 4.89543 22 6 22H18C19.1046 22 20 21.1046 20 20V8L14 2Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M14 2V8H20M16 13H8M16 17H8M10 9H8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span><?= $this->e($this->t('admin.posts')) ?></span>
                    </a>
                <?php endif; ?>

                <?php if ($canAny(['categories.manage'])): ?>
                    <a class="admin-nav__link" href="/admin/categories" <?= str_starts_with($currentPath, '/admin/categories') ? 'aria-current="page"' : '' ?>>
                        <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M22 19C22 20.1046 21.1046 21 20 21H4C2.89543 21 2 20.1046 2 19V5C2 3.89543 2.89543 3 4 3H9L11 6H20C21.1046 6 22 6.89543 22 8V19Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span><?= $this->e($this->t('admin.categories')) ?></span>
                    </a>
                <?php endif; ?>

                <?php if ($canAny(['tags.manage'])): ?>
                    <a class="admin-nav__link" href="/admin/tags" <?= str_starts_with($currentPath, '/admin/tags') ? 'aria-current="page"' : '' ?>>
                        <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M20.59 13.41L13.42 20.58C12.6391 21.3601 11.5804 21.7982 10.4765 21.7982C9.37258 21.7982 8.31388 21.3601 7.533 20.58L2 15.05V2H15.05L20.59 7.54C21.3674 8.32203 21.8036 9.38001 21.8036 10.4825C21.8036 11.585 21.3674 12.643 20.59 13.41Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="7.5" cy="7.5" r="1.5" fill="currentColor"/>
                        </svg>
                        <span><?= $this->e($this->t('admin.tags')) ?></span>
                    </a>
                <?php endif; ?>

                <?php if ($canAny(['comments.moderate'])): ?>
                    <a class="admin-nav__link" href="/admin/comments" <?= str_starts_with($currentPath, '/admin/comments') ? 'aria-current="page"' : '' ?>>
                        <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M21 15C21 15.5304 20.7893 16.0391 20.4142 16.4142C20.0391 16.7893 19.5304 17 19 17H7L3 21V5C3 4.46957 3.21071 3.96086 3.58579 3.58579C3.96086 3.21071 4.46957 3 5 3H19C19.5304 3 20.0391 3.21071 20.4142 3.58579C20.7893 3.96086 21 4.46957 21 5V15Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span><?= $this->e($this->t('admin.comments')) ?></span>
                    </a>
                <?php endif; ?>

                <?php if ($canAny(['users.manage'])): ?>
                    <a class="admin-nav__link" href="/admin/users" <?= str_starts_with($currentPath, '/admin/users') ? 'aria-current="page"' : '' ?>>
                        <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M17 21V19C17 16.7909 15.2091 15 13 15H5C2.79086 15 1 16.7909 1 19V21M23 21V19C22.9986 17.177 21.765 15.5857 20 15.13M16 3.13C17.7699 3.58317 19.0078 5.17799 19.0078 7.005C19.0078 8.83201 17.7699 10.4268 16 10.88M13 7C13 9.20914 11.2091 11 9 11C6.79086 11 5 9.20914 5 7C5 4.79086 6.79086 3 9 3C11.2091 3 13 4.79086 13 7Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span><?= $this->e($this->t('admin.users')) ?></span>
                    </a>
                <?php endif; ?>

                <?php if ($canAny(['roles.manage'])): ?>
                    <a class="admin-nav__link" href="/admin/roles" <?= str_starts_with($currentPath, '/admin/roles') ? 'aria-current="page"' : '' ?>>
                        <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M12 22C12 22 20 18 20 12V5L12 2L4 5V12C4 18 12 22 12 22Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span><?= $this->e($this->t('admin.roles')) ?></span>
                    </a>
                <?php endif; ?>

                <?php if ($canAny(['settings.manage'])): ?>
                    <a class="admin-nav__link" href="/admin/settings" <?= str_starts_with($currentPath, '/admin/settings') ? 'aria-current="page"' : '' ?>>
                        <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/>
                            <path d="M19.4 15A1.65 1.65 0 0 0 19.73 16.82L19.79 16.88A2 2 0 1 1 16.96 19.71L16.9 19.65A1.65 1.65 0 0 0 15.08 19.32A1.65 1.65 0 0 0 14.08 20.83V21A2 2 0 1 1 10.08 21V20.91A1.65 1.65 0 0 0 9 19.4A1.65 1.65 0 0 0 7.18 19.73L7.12 19.79A2 2 0 1 1 4.29 16.96L4.35 16.9A1.65 1.65 0 0 0 4.68 15.08A1.65 1.65 0 0 0 3.17 14.08H3A2 2 0 1 1 3 10.08H3.09A1.65 1.65 0 0 0 4.6 9A1.65 1.65 0 0 0 4.27 7.18L4.21 7.12A2 2 0 1 1 7.04 4.29L7.1 4.35A1.65 1.65 0 0 0 8.92 4.68H9A1.65 1.65 0 0 0 10 3.17V3A2 2 0 1 1 14 3V3.09A1.65 1.65 0 0 0 15 4.6A1.65 1.65 0 0 0 16.82 4.27L16.88 4.21A2 2 0 1 1 19.71 7.04L19.65 7.1A1.65 1.65 0 0 0 19.32 8.92V9A1.65 1.65 0 0 0 20.83 10H21A2 2 0 1 1 21 14H20.91A1.65 1.65 0 0 0 19.4 15Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span><?= $this->e($this->t('admin.settings')) ?></span>
                    </a>
                <?php endif; ?>
            </nav>

            <div class="admin-sidebar__footer">
                <a class="admin-nav__link" href="/">
                    <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M18 13V19C18 20.1046 17.1046 21 16 21H5C3.89543 21 3 20.1046 3 19V8C3 6.89543 3.89543 6 5 6H11M15 3H21M21 3V9M10 14L21 3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span><?= $this->e($this->t('admin.view_public_blog')) ?></span>
                </a>
            </div>
        </aside>

        <div class="admin-main-wrap">
            <header class="admin-topbar">
                <div class="admin-topbar__left">
                    <button
                        type="button"
                        class="admin-sidebar-toggle"
                        data-sidebar-toggle
                        aria-expanded="false"
                        aria-controls="admin-sidebar"
                        aria-label="<?= $this->e($this->t('admin.toggle_sidebar')) ?>"
                    >
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M3 12H21M3 6H21M3 18H21" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                    <span class="admin-topbar__title"><?= $this->e($topbarTitle ?? $this->t('admin.dashboard')) ?></span>
                </div>

                <div class="admin-topbar__right">
                    <a class="btn-ghost btn-sm admin-topbar__public-link" href="/"><?= $this->e($this->t('admin.view_public_blog')) ?> ↗</a>

                    <?= $this->partial('partials/lang_switcher', ['currentUri' => $currentUri ?? '/admin']) ?>

                    <?php if ($user !== null): ?>
                        <div class="user-menu" data-user-menu>
                            <button
                                type="button"
                                class="user-menu__trigger"
                                data-user-menu-toggle
                                aria-expanded="false"
                                aria-controls="admin-user-menu"
                                aria-label="<?= $this->e($this->t('admin.user_menu')) ?>"
                            >
                                <img class="user-menu__avatar" src="<?= $this->e($avatarSrc) ?>" alt="<?= $this->e($user->name) ?>" width="32" height="32">
                                <span class="user-menu__name"><?= $this->e($user->name) ?></span>
                            </button>

                            <div id="admin-user-menu" class="user-menu__panel" hidden>
                                <div class="user-menu__meta">
                                    <p class="user-menu__meta-name"><?= $this->e($user->name) ?></p>
                                    <p class="user-menu__meta-email"><?= $this->e($user->email) ?></p>
                                    <?php if ($user->roleName !== null): ?>
                                        <span class="badge badge--primary"><?= $this->e($user->roleName) ?></span>
                                    <?php endif; ?>
                                </div>
                                <form method="post" action="/logout" data-confirm="<?= $this->e($this->t('admin.confirm_logout')) ?>">
                                    <?= $this->csrfField() ?>
                                    <button type="submit" class="btn-secondary btn-block btn-sm"><?= $this->e($this->t('nav.logout')) ?></button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </header>

            <main id="admin-main" class="admin-content" tabindex="-1">
                <?= $this->partial('partials/flash', ['flashes' => $flashes ?? []]) ?>
                <?= $content ?>
            </main>
        </div>
    </div>
</body>
</html>
