<?php

declare(strict_types=1);

use App\Domain\Enum\Locale;

$currentValues = is_array($values ?? null) ? $values : [];
$fieldErrors = is_array($errors ?? null) ? $errors : [];
$oldInput = is_array($old ?? null) ? $old : [];
$locales = is_array($supportedLocales ?? null) ? $supportedLocales : Locale::cases();
$formats = is_array($dateFormats ?? null) ? $dateFormats : ['d M Y', 'Y-m-d', 'd/m/Y'];

$val = static function (string $key, string $fallback = '') use ($oldInput, $currentValues): string {
    if ($oldInput !== [] && array_key_exists($key, $oldInput) && is_scalar($oldInput[$key])) {
        return (string) $oldInput[$key];
    }

    return (string) ($currentValues[$key] ?? $fallback);
};

$checked = static function (string $key) use ($oldInput, $currentValues): bool {
    if ($oldInput !== []) {
        $raw = $oldInput[$key] ?? '';
        return is_scalar($raw) && in_array((string) $raw, ['1', 'on', 'true', 'yes'], true);
    }

    return ($currentValues[$key] ?? '0') === '1';
};

$formatLabels = [
    'd M Y' => $this->t('admin.settings.date_format_dmy_text'),
    'Y-m-d' => $this->t('admin.settings.date_format_iso'),
    'd/m/Y' => $this->t('admin.settings.date_format_dmy'),
];
?>
<section aria-labelledby="admin-settings-heading">
    <header class="admin-page-header">
        <div>
            <h1 id="admin-settings-heading" class="admin-page-header__title"><?= $this->e($this->t('admin.settings.title')) ?></h1>
            <p class="admin-page-header__subtitle"><?= $this->e($this->t('admin.settings.subtitle')) ?></p>
        </div>
    </header>

    <form class="settings-layout" method="post" action="/admin/settings" novalidate>
        <?= $this->csrfField() ?>

        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><?= $this->e($this->t('admin.settings.section_general')) ?></h2>
            </div>
            <div class="admin-card__body admin-form">
                <div class="form-field">
                    <label for="setting-site-name"><?= $this->e($this->t('admin.settings.field_site_name')) ?></label>
                    <input
                        id="setting-site-name"
                        class="form-input"
                        type="text"
                        name="site_name"
                        maxlength="120"
                        required
                        value="<?= $this->e($val('site_name', 'Nosso Blog')) ?>"
                        <?= isset($fieldErrors['site_name']) ? 'aria-invalid="true" aria-describedby="setting-site-name-error"' : '' ?>
                    >
                    <?php if (isset($fieldErrors['site_name'])): ?>
                        <p id="setting-site-name-error" class="field-error"><?= $this->e($fieldErrors['site_name']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-grid form-grid--two">
                    <div class="form-field">
                        <label for="setting-hero-badge"><?= $this->e($this->t('admin.settings.field_hero_badge')) ?></label>
                        <input
                            id="setting-hero-badge"
                            class="form-input"
                            type="text"
                            name="hero_badge"
                            maxlength="80"
                            value="<?= $this->e($val('hero_badge')) ?>"
                            aria-describedby="<?= isset($fieldErrors['hero_badge']) ? 'setting-hero-badge-error setting-hero-badge-hint' : 'setting-hero-badge-hint' ?>"
                            <?= isset($fieldErrors['hero_badge']) ? 'aria-invalid="true"' : '' ?>
                        >
                        <p id="setting-hero-badge-hint" class="field-hint"><?= $this->e($this->t('admin.settings.hero_fallback_hint')) ?></p>
                        <?php if (isset($fieldErrors['hero_badge'])): ?>
                            <p id="setting-hero-badge-error" class="field-error"><?= $this->e($fieldErrors['hero_badge']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="setting-hero-title"><?= $this->e($this->t('admin.settings.field_hero_title')) ?></label>
                        <input
                            id="setting-hero-title"
                            class="form-input"
                            type="text"
                            name="hero_title"
                            maxlength="160"
                            value="<?= $this->e($val('hero_title')) ?>"
                            aria-describedby="<?= isset($fieldErrors['hero_title']) ? 'setting-hero-title-error setting-hero-title-hint' : 'setting-hero-title-hint' ?>"
                            <?= isset($fieldErrors['hero_title']) ? 'aria-invalid="true"' : '' ?>
                        >
                        <p id="setting-hero-title-hint" class="field-hint"><?= $this->e($this->t('admin.settings.hero_fallback_hint')) ?></p>
                        <?php if (isset($fieldErrors['hero_title'])): ?>
                            <p id="setting-hero-title-error" class="field-error"><?= $this->e($fieldErrors['hero_title']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-field">
                    <label for="setting-hero-subtitle"><?= $this->e($this->t('admin.settings.field_hero_subtitle')) ?></label>
                    <textarea
                        id="setting-hero-subtitle"
                        class="form-textarea"
                        name="hero_subtitle"
                        rows="2"
                        maxlength="500"
                        aria-describedby="<?= isset($fieldErrors['hero_subtitle']) ? 'setting-hero-subtitle-error setting-hero-subtitle-hint' : 'setting-hero-subtitle-hint' ?>"
                        <?= isset($fieldErrors['hero_subtitle']) ? 'aria-invalid="true"' : '' ?>
                    ><?= $this->e($val('hero_subtitle')) ?></textarea>
                    <p id="setting-hero-subtitle-hint" class="field-hint"><?= $this->e($this->t('admin.settings.hero_fallback_hint')) ?></p>
                    <?php if (isset($fieldErrors['hero_subtitle'])): ?>
                        <p id="setting-hero-subtitle-error" class="field-error"><?= $this->e($fieldErrors['hero_subtitle']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-field">
                    <label for="setting-footer-text"><?= $this->e($this->t('admin.settings.field_footer_text')) ?></label>
                    <input
                        id="setting-footer-text"
                        class="form-input"
                        type="text"
                        name="footer_text"
                        maxlength="255"
                        value="<?= $this->e($val('footer_text')) ?>"
                        aria-describedby="<?= isset($fieldErrors['footer_text']) ? 'setting-footer-text-error setting-footer-text-hint' : 'setting-footer-text-hint' ?>"
                        <?= isset($fieldErrors['footer_text']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p id="setting-footer-text-hint" class="field-hint"><?= $this->e($this->t('admin.settings.footer_fallback_hint')) ?></p>
                    <?php if (isset($fieldErrors['footer_text'])): ?>
                        <p id="setting-footer-text-error" class="field-error"><?= $this->e($fieldErrors['footer_text']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><?= $this->e($this->t('admin.settings.section_localization')) ?></h2>
            </div>
            <div class="admin-card__body admin-form">
                <div class="form-grid form-grid--two">
                    <div class="form-field">
                        <label for="setting-default-locale"><?= $this->e($this->t('admin.settings.field_default_locale')) ?></label>
                        <select
                            id="setting-default-locale"
                            class="form-select"
                            name="default_locale"
                            <?= isset($fieldErrors['default_locale']) ? 'aria-invalid="true" aria-describedby="setting-default-locale-error"' : '' ?>
                        >
                            <?php $selectedLocale = $val('default_locale', 'en'); ?>
                            <?php foreach ($locales as $localeCase): ?>
                                <?php if (!$localeCase instanceof Locale) { continue; } ?>
                                <option value="<?= $this->e($localeCase->value) ?>" <?= $selectedLocale === $localeCase->value ? 'selected' : '' ?>>
                                    <?= $this->e($localeCase->label()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($fieldErrors['default_locale'])): ?>
                            <p id="setting-default-locale-error" class="field-error"><?= $this->e($fieldErrors['default_locale']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="setting-date-format"><?= $this->e($this->t('admin.settings.field_date_format')) ?></label>
                        <select
                            id="setting-date-format"
                            class="form-select"
                            name="date_format"
                            <?= isset($fieldErrors['date_format']) ? 'aria-invalid="true" aria-describedby="setting-date-format-error"' : '' ?>
                        >
                            <?php $selectedFormat = $val('date_format', 'd M Y'); ?>
                            <?php foreach ($formats as $formatValue): ?>
                                <option value="<?= $this->e($formatValue) ?>" <?= $selectedFormat === $formatValue ? 'selected' : '' ?>>
                                    <?= $this->e($formatLabels[$formatValue] ?? $formatValue) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($fieldErrors['date_format'])): ?>
                            <p id="setting-date-format-error" class="field-error"><?= $this->e($fieldErrors['date_format']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><?= $this->e($this->t('admin.settings.section_reading')) ?></h2>
            </div>
            <div class="admin-card__body admin-form">
                <div class="form-field">
                    <label for="setting-posts-per-page"><?= $this->e($this->t('admin.settings.field_posts_per_page')) ?></label>
                    <input
                        id="setting-posts-per-page"
                        class="form-input"
                        type="number"
                        name="posts_per_page"
                        min="1"
                        max="50"
                        required
                        value="<?= $this->e($val('posts_per_page', '9')) ?>"
                        aria-describedby="<?= isset($fieldErrors['posts_per_page']) ? 'setting-posts-per-page-error setting-posts-per-page-hint' : 'setting-posts-per-page-hint' ?>"
                        <?= isset($fieldErrors['posts_per_page']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p id="setting-posts-per-page-hint" class="field-hint"><?= $this->e($this->t('admin.settings.posts_per_page_hint')) ?></p>
                    <?php if (isset($fieldErrors['posts_per_page'])): ?>
                        <p id="setting-posts-per-page-error" class="field-error"><?= $this->e($fieldErrors['posts_per_page']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="settings-toggles">
                    <label class="form-checkbox-row" for="setting-show-ribbons">
                        <input id="setting-show-ribbons" type="checkbox" name="show_ribbons" value="1" <?= $checked('show_ribbons') ? 'checked' : '' ?>>
                        <span><?= $this->e($this->t('admin.settings.field_show_ribbons')) ?></span>
                    </label>

                    <label class="form-checkbox-row" for="setting-comments-enabled">
                        <input id="setting-comments-enabled" type="checkbox" name="comments_enabled" value="1" <?= $checked('comments_enabled') ? 'checked' : '' ?>>
                        <span><?= $this->e($this->t('admin.settings.field_comments_enabled')) ?></span>
                    </label>

                    <label class="form-checkbox-row" for="setting-comments-auto-approve">
                        <input id="setting-comments-auto-approve" type="checkbox" name="comments_auto_approve" value="1" <?= $checked('comments_auto_approve') ? 'checked' : '' ?>>
                        <span><?= $this->e($this->t('admin.settings.field_comments_auto_approve')) ?></span>
                    </label>

                    <label class="form-checkbox-row" for="setting-registration-enabled">
                        <input id="setting-registration-enabled" type="checkbox" name="registration_enabled" value="1" <?= $checked('registration_enabled') ? 'checked' : '' ?>>
                        <span><?= $this->e($this->t('admin.settings.field_registration_enabled')) ?></span>
                    </label>
                </div>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><?= $this->e($this->t('admin.settings.section_seo')) ?></h2>
            </div>
            <div class="admin-card__body admin-form">
                <div class="form-field">
                    <label for="setting-seo-description"><?= $this->e($this->t('admin.settings.field_seo_description')) ?></label>
                    <textarea
                        id="setting-seo-description"
                        class="form-textarea"
                        name="seo_description"
                        rows="3"
                        maxlength="320"
                        <?= isset($fieldErrors['seo_description']) ? 'aria-invalid="true" aria-describedby="setting-seo-description-error"' : '' ?>
                    ><?= $this->e($val('seo_description')) ?></textarea>
                    <?php if (isset($fieldErrors['seo_description'])): ?>
                        <p id="setting-seo-description-error" class="field-error"><?= $this->e($fieldErrors['seo_description']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-field">
                    <label for="setting-seo-og-image"><?= $this->e($this->t('admin.settings.field_seo_og_image')) ?></label>
                    <input
                        id="setting-seo-og-image"
                        class="form-input"
                        type="text"
                        name="seo_og_image"
                        maxlength="500"
                        placeholder="/assets/img/covers/cover-01.svg"
                        value="<?= $this->e($val('seo_og_image')) ?>"
                        aria-describedby="<?= isset($fieldErrors['seo_og_image']) ? 'setting-seo-og-image-error setting-seo-og-image-hint' : 'setting-seo-og-image-hint' ?>"
                        <?= isset($fieldErrors['seo_og_image']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p id="setting-seo-og-image-hint" class="field-hint"><?= $this->e($this->t('admin.settings.og_image_hint')) ?></p>
                    <?php if (isset($fieldErrors['seo_og_image'])): ?>
                        <p id="setting-seo-og-image-error" class="field-error"><?= $this->e($fieldErrors['seo_og_image']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="settings-actions">
            <button type="submit" class="btn-primary"><?= $this->e($this->t('admin.settings.save_button')) ?></button>
        </div>
    </form>
</section>
