<?php

declare(strict_types=1);

use App\Domain\Entity\Category;

$settings = is_array($siteSettings ?? null) ? $siteSettings : [];
$siteName = (string) ($settings['siteName'] ?? $this->t('app.name'));
$footerText = trim((string) ($settings['footerText'] ?? ''));
if ($footerText === '') {
    $footerText = $this->t('app.footer_rights');
}

$categoriesList = is_array($navCategories ?? null) ? $navCategories : [];
$footerCategories = [];
foreach ($categoriesList as $item) {
    if (is_array($item) && ($item['category'] ?? null) instanceof Category) {
        $footerCategories[] = $item['category'];
    } elseif ($item instanceof Category) {
        $footerCategories[] = $item;
    }
}
?>
<footer class="site-footer">
    <div class="footer-inner">
        <div>
            <a class="brand" href="/">
                <svg class="brand__mark" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                    <rect width="32" height="32" rx="8" fill="#7F56D9"/>
                    <circle cx="16" cy="16" r="7" fill="#FFFFFF"/>
                    <circle cx="16" cy="16" r="3" fill="#6941C6"/>
                </svg>
                <span><?= $this->e($siteName) ?></span>
            </a>
            <p class="footer-tagline"><?= $this->e($this->t('app.tagline')) ?></p>
        </div>

        <nav aria-label="<?= $this->e($this->t('footer.navigation')) ?>">
            <h2 class="footer-heading"><?= $this->e($this->t('footer.categories')) ?></h2>
            <ul class="footer-links">
                <li><a href="/"><?= $this->e($this->t('nav.all_articles')) ?></a></li>
                <?php foreach ($footerCategories as $cat): ?>
                    <li>
                        <a href="/category/<?= $this->e(rawurlencode($cat->slug)) ?>">
                            <?= $this->e($cat->name) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div>
            <h2 class="footer-heading"><?= $this->e($this->t('footer.languages')) ?></h2>
            <?= $this->partial('partials/lang_switcher', ['currentUri' => $currentUri ?? '/']) ?>
        </div>
    </div>

    <div class="footer-bottom">
        <p><?= $this->e($footerText) ?></p>
    </div>
</footer>
