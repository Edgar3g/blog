<?php

declare(strict_types=1);

use App\Domain\Enum\Locale;

$activeLocale = $this->locale();
$rawUri = is_string($currentUri ?? null) && str_starts_with($currentUri, '/') ? $currentUri : '/';
$parsedUrl = parse_url($rawUri);
$cleanPath = is_array($parsedUrl) && isset($parsedUrl['path']) && str_starts_with($parsedUrl['path'], '/')
    ? $parsedUrl['path']
    : '/';

$queryParams = [];
if (is_array($parsedUrl) && isset($parsedUrl['query'])) {
    parse_str($parsedUrl['query'], $queryParams);
    unset($queryParams['lang']);
}

$cleanRedirect = $queryParams !== [] ? $cleanPath . '?' . http_build_query($queryParams) : $cleanPath;
?>
<nav class="lang-nav" aria-label="<?= $this->e($this->t('nav.language')) ?>">
    <?php foreach (Locale::cases() as $localeOption): ?>
        <a
            class="lang-link"
            href="/locale/<?= $this->e($localeOption->value) ?>?redirect=<?= $this->e(rawurlencode($cleanRedirect)) ?>"
            hreflang="<?= $this->e($localeOption->value) ?>"
            <?= $activeLocale === $localeOption ? 'aria-current="true"' : '' ?>
        ><?= $this->e($localeOption->shortLabel()) ?></a>
    <?php endforeach; ?>
</nav>
