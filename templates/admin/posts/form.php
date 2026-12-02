<?php

declare(strict_types=1);

use App\Domain\Entity\Category;
use App\Domain\Entity\Post;
use App\Domain\Entity\Tag;
use App\Domain\Enum\Locale;
use App\Domain\Enum\PostStatus;

$editingPost = ($post ?? null) instanceof Post ? $post : null;
$isEdit = $editingPost !== null;
$actionUrl = $isEdit ? '/admin/posts/' . $editingPost->id . '/edit' : '/admin/posts/create';

$categoryList = is_array($categories ?? null) ? $categories : [];
$tagList = is_array($tags ?? null) ? $tags : [];
$fieldErrors = is_array($errors ?? null) ? $errors : [];
$oldInput = is_array($old ?? null) ? $old : [];
$allowPublish = (bool) ($canPublish ?? false);

$titleValue = is_string($oldInput['title'] ?? null) ? $oldInput['title'] : ($editingPost?->title ?? '');
$slugValue = is_string($oldInput['slug'] ?? null) ? $oldInput['slug'] : ($editingPost?->slug ?? '');
$excerptValue = is_string($oldInput['excerpt'] ?? null) ? $oldInput['excerpt'] : ($editingPost?->excerpt ?? '');
$contentValue = is_string($oldInput['content'] ?? null) ? $oldInput['content'] : ($editingPost?->content ?? '');

$selectedCategory = isset($oldInput['category_id'])
    ? (int) $oldInput['category_id']
    : ($editingPost?->categoryId ?? 0);

$selectedLocale = is_string($oldInput['locale'] ?? null)
    ? $oldInput['locale']
    : ($editingPost?->locale->value ?? $this->locale()->value);

$selectedStatus = is_string($oldInput['status'] ?? null)
    ? $oldInput['status']
    : ($editingPost?->status->value ?? PostStatus::Draft->value);

$publishedAtValue = '';
if (is_string($oldInput['published_at'] ?? null)) {
    $publishedAtValue = $oldInput['published_at'];
} elseif ($editingPost?->publishedAt !== null) {
    $publishedAtValue = $editingPost->publishedAt
        ->setTimezone(new DateTimeZone('UTC'))
        ->format('Y-m-d\TH:i');
}

$rawFeatured = $oldInput['is_featured'] ?? '';
$isFeaturedChecked = $oldInput !== []
    ? (is_scalar($rawFeatured) && in_array((string) $rawFeatured, ['1', 'on', 'true', 'yes'], true))
    : ($editingPost?->isFeatured ?? false);

$selectedTagIds = [];
if ($oldInput !== []) {
    $rawTagIds = is_array($oldInput['tag_ids'] ?? null) ? $oldInput['tag_ids'] : [];
    $selectedTagIds = array_map('intval', $rawTagIds);
} elseif ($editingPost !== null) {
    foreach ($editingPost->tags as $tag) {
        $selectedTagIds[] = $tag->id;
    }
}

$coverUrlValue = is_string($oldInput['cover_image_url'] ?? null)
    ? $oldInput['cover_image_url']
    : ($editingPost?->coverImagePath ?? '');

$rawRemoveCover = $oldInput['remove_cover'] ?? '';
$removeCoverChecked = $oldInput !== []
    && is_scalar($rawRemoveCover)
    && in_array((string) $rawRemoveCover, ['1', 'on', 'true', 'yes'], true);

$previewSrc = (!$removeCoverChecked && $coverUrlValue !== '' && !isset($fieldErrors['cover_image_url']))
    ? $coverUrlValue
    : '';

$statusChoices = $allowPublish
    ? PostStatus::cases()
    : [($editingPost?->status ?? PostStatus::Draft)];
?>
<section aria-labelledby="post-form-heading">
    <header class="admin-page-header">
        <div>
            <h1 id="post-form-heading" class="admin-page-header__title">
                <?= $this->e($this->t($isEdit ? 'admin.posts.edit_title' : 'admin.posts.create_title')) ?>
            </h1>
            <p class="admin-page-header__subtitle"><?= $this->e($this->t('admin.posts.subtitle')) ?></p>
        </div>

        <div class="admin-page-header__actions">
            <a class="btn-secondary" href="/admin/posts"><?= $this->e($this->t('admin.posts.back_to_list')) ?></a>
        </div>
    </header>

    <?php if (isset($fieldErrors['form'])): ?>
        <div class="flash flash--error" role="alert">
            <span><?= $this->e($fieldErrors['form']) ?></span>
        </div>
    <?php endif; ?>

    <form class="post-form-layout" method="post" action="<?= $this->e($actionUrl) ?>" enctype="multipart/form-data" novalidate>
        <?= $this->csrfField() ?>

        <div class="admin-card">
            <div class="admin-card__body admin-form">
                <div class="form-field">
                    <label for="post-title"><?= $this->e($this->t('admin.posts.field_title')) ?></label>
                    <input
                        id="post-title"
                        class="form-input"
                        type="text"
                        name="title"
                        maxlength="255"
                        required
                        data-slug-source
                        value="<?= $this->e($titleValue) ?>"
                        <?= isset($fieldErrors['title']) ? 'aria-invalid="true" aria-describedby="post-title-error"' : '' ?>
                    >
                    <?php if (isset($fieldErrors['title'])): ?>
                        <p id="post-title-error" class="field-error"><?= $this->e($fieldErrors['title']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-field">
                    <label for="post-slug"><?= $this->e($this->t('admin.posts.field_slug')) ?></label>
                    <input
                        id="post-slug"
                        class="form-input"
                        type="text"
                        name="slug"
                        maxlength="200"
                        pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                        data-slug-target
                        data-slug-edited="<?= $isEdit || $slugValue !== '' ? 'true' : 'false' ?>"
                        aria-describedby="<?= isset($fieldErrors['slug']) ? 'post-slug-error post-slug-hint' : 'post-slug-hint' ?>"
                        value="<?= $this->e($slugValue) ?>"
                        <?= isset($fieldErrors['slug']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p id="post-slug-hint" class="field-hint"><?= $this->e($this->t('admin.posts.slug_hint')) ?></p>
                    <?php if (isset($fieldErrors['slug'])): ?>
                        <p id="post-slug-error" class="field-error"><?= $this->e($fieldErrors['slug']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-field">
                    <label for="post-excerpt"><?= $this->e($this->t('admin.posts.field_excerpt')) ?></label>
                    <textarea
                        id="post-excerpt"
                        class="form-textarea"
                        name="excerpt"
                        rows="3"
                        required
                        <?= isset($fieldErrors['excerpt']) ? 'aria-invalid="true" aria-describedby="post-excerpt-error"' : '' ?>
                    ><?= $this->e($excerptValue) ?></textarea>
                    <?php if (isset($fieldErrors['excerpt'])): ?>
                        <p id="post-excerpt-error" class="field-error"><?= $this->e($fieldErrors['excerpt']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-field">
                    <label for="post-content"><?= $this->e($this->t('admin.posts.field_content')) ?></label>
                    <textarea
                        id="post-content"
                        class="form-textarea form-textarea--code"
                        name="content"
                        rows="16"
                        required
                        aria-describedby="<?= isset($fieldErrors['content']) ? 'post-content-error post-content-hint' : 'post-content-hint' ?>"
                        <?= isset($fieldErrors['content']) ? 'aria-invalid="true"' : '' ?>
                    ><?= $this->e($contentValue) ?></textarea>
                    <p id="post-content-hint" class="field-hint"><?= $this->e($this->t('admin.posts.content_hint')) ?></p>
                    <?php if (isset($fieldErrors['content'])): ?>
                        <p id="post-content-error" class="field-error"><?= $this->e($fieldErrors['content']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <aside class="post-form-sidebar">
            <div class="admin-card">
                <div class="admin-card__header">
                    <h2 class="admin-card__title"><?= $this->e($this->t('admin.posts.section_publishing')) ?></h2>
                </div>
                <div class="admin-card__body admin-form">
                    <div class="form-field">
                        <label for="post-status"><?= $this->e($this->t('admin.posts.field_status')) ?></label>
                        <select
                            id="post-status"
                            class="form-select"
                            name="status"
                            <?= isset($fieldErrors['status']) ? 'aria-invalid="true" aria-describedby="post-status-error"' : '' ?>
                        >
                            <?php foreach ($statusChoices as $statusChoice): ?>
                                <option value="<?= $this->e($statusChoice->value) ?>" <?= $selectedStatus === $statusChoice->value ? 'selected' : '' ?>>
                                    <?= $this->e($this->t($statusChoice->labelKey())) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!$allowPublish): ?>
                            <p class="field-hint"><?= $this->e($this->t('admin.posts.publish_permission_hint')) ?></p>
                        <?php endif; ?>
                        <?php if (isset($fieldErrors['status'])): ?>
                            <p id="post-status-error" class="field-error"><?= $this->e($fieldErrors['status']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="post-published-at"><?= $this->e($this->t('admin.posts.field_published_at')) ?></label>
                        <input
                            id="post-published-at"
                            class="form-input"
                            type="datetime-local"
                            name="published_at"
                            value="<?= $this->e($publishedAtValue) ?>"
                            <?= isset($fieldErrors['published_at']) ? 'aria-invalid="true" aria-describedby="post-published-at-error"' : '' ?>
                        >
                        <?php if (isset($fieldErrors['published_at'])): ?>
                            <p id="post-published-at-error" class="field-error"><?= $this->e($fieldErrors['published_at']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="post-category"><?= $this->e($this->t('admin.posts.field_category')) ?></label>
                        <select
                            id="post-category"
                            class="form-select"
                            name="category_id"
                            required
                            <?= isset($fieldErrors['category_id']) ? 'aria-invalid="true" aria-describedby="post-category-error"' : '' ?>
                        >
                            <option value=""><?= $this->e($this->t('admin.posts.select_category')) ?></option>
                            <?php foreach ($categoryList as $category): ?>
                                <?php if (!$category instanceof Category) { continue; } ?>
                                <option value="<?= $this->e((string) $category->id) ?>" <?= $selectedCategory === $category->id ? 'selected' : '' ?>>
                                    <?= $this->e($category->name) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($fieldErrors['category_id'])): ?>
                            <p id="post-category-error" class="field-error"><?= $this->e($fieldErrors['category_id']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="post-locale"><?= $this->e($this->t('admin.posts.field_locale')) ?></label>
                        <select
                            id="post-locale"
                            class="form-select"
                            name="locale"
                            required
                            <?= isset($fieldErrors['locale']) ? 'aria-invalid="true" aria-describedby="post-locale-error"' : '' ?>
                        >
                            <?php foreach (Locale::cases() as $localeCase): ?>
                                <option value="<?= $this->e($localeCase->value) ?>" <?= $selectedLocale === $localeCase->value ? 'selected' : '' ?>>
                                    <?= $this->e($localeCase->label()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($fieldErrors['locale'])): ?>
                            <p id="post-locale-error" class="field-error"><?= $this->e($fieldErrors['locale']) ?></p>
                        <?php endif; ?>
                    </div>

                    <label class="form-checkbox-row" for="post-featured">
                        <input id="post-featured" type="checkbox" name="is_featured" value="1" <?= $isFeaturedChecked ? 'checked' : '' ?>>
                        <span><?= $this->e($this->t('admin.posts.field_featured')) ?></span>
                    </label>

                    <fieldset class="form-field">
                        <legend><?= $this->e($this->t('admin.posts.field_tags')) ?></legend>
                        <div class="tag-checkbox-grid">
                            <?php foreach ($tagList as $tag): ?>
                                <?php if (!$tag instanceof Tag) { continue; } ?>
                                <label class="tag-checkbox-pill">
                                    <input
                                        type="checkbox"
                                        name="tag_ids[]"
                                        value="<?= $this->e((string) $tag->id) ?>"
                                        <?= in_array($tag->id, $selectedTagIds, true) ? 'checked' : '' ?>
                                    >
                                    <span><?= $this->e($tag->name) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                </div>
            </div>

            <div class="admin-card">
                <div class="admin-card__header">
                    <h2 class="admin-card__title"><?= $this->e($this->t('admin.posts.section_media')) ?></h2>
                </div>
                <div class="admin-card__body admin-form">
                    <div
                        class="cover-preview"
                        data-cover-preview-frame
                        data-preview-id="cover-preview-img"
                        data-preview-class="cover-preview__img"
                        data-preview-alt="<?= $this->e($this->t('admin.posts.cover_preview_alt')) ?>"
                    >
                        <?php if ($previewSrc !== ''): ?>
                            <img
                                id="cover-preview-img"
                                class="cover-preview__img"
                                src="<?= $this->e($previewSrc) ?>"
                                alt="<?= $this->e($this->t('admin.posts.cover_preview_alt')) ?>"
                                data-cover-preview-img
                            >
                        <?php endif; ?>
                        <span class="cover-preview__empty" data-cover-preview-empty <?= $previewSrc !== '' ? 'hidden' : '' ?>>
                            <?= $this->e($this->t('admin.posts.cover_preview_empty')) ?>
                        </span>
                    </div>

                    <div class="form-field">
                        <label for="post-cover-file"><?= $this->e($this->t('admin.posts.field_cover_file')) ?></label>
                        <input
                            id="post-cover-file"
                            class="form-input"
                            type="file"
                            name="cover_image"
                            accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                            data-cover-input
                            <?= isset($fieldErrors['cover_image']) ? 'aria-invalid="true" aria-describedby="post-cover-file-error"' : '' ?>
                        >
                        <p class="field-hint"><?= $this->e($this->t('admin.posts.cover_hint')) ?></p>
                        <?php if (isset($fieldErrors['cover_image'])): ?>
                            <p id="post-cover-file-error" class="field-error"><?= $this->e($fieldErrors['cover_image']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="post-cover-url"><?= $this->e($this->t('admin.posts.field_cover_url')) ?></label>
                        <input
                            id="post-cover-url"
                            class="form-input"
                            type="text"
                            name="cover_image_url"
                            value="<?= $this->e($coverUrlValue) ?>"
                            placeholder="/assets/img/covers/cover-01.svg"
                            data-cover-url-input
                            <?= isset($fieldErrors['cover_image_url']) ? 'aria-invalid="true" aria-describedby="post-cover-url-error"' : '' ?>
                        >
                        <?php if (isset($fieldErrors['cover_image_url'])): ?>
                            <p id="post-cover-url-error" class="field-error"><?= $this->e($fieldErrors['cover_image_url']) ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if ($editingPost?->coverImagePath !== null): ?>
                        <label class="form-checkbox-row" for="post-remove-cover">
                            <input id="post-remove-cover" type="checkbox" name="remove_cover" value="1" data-cover-remove <?= $removeCoverChecked ? 'checked' : '' ?>>
                            <span><?= $this->e($this->t('admin.posts.remove_cover')) ?></span>
                        </label>
                    <?php endif; ?>

                    <button type="submit" class="btn-primary btn-block">
                        <?= $this->e($this->t($isEdit ? 'action.save' : 'action.create')) ?>
                    </button>
                    <a class="btn-secondary btn-block" href="/admin/posts">
                        <?= $this->e($this->t('action.cancel')) ?>
                    </a>
                </div>
            </div>
        </aside>
    </form>
</section>
