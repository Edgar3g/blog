<?php

declare(strict_types=1);

use App\Domain\Entity\Category;

$categoryRows = is_array($categories ?? null) ? $categories : [];
$fieldErrors = is_array($errors ?? null) ? $errors : [];
$oldInput = is_array($old ?? null) ? $old : [];
$editId = is_int($editingId ?? null) ? $editingId : null;
$isEditing = $editId !== null;
$formAction = $isEditing ? '/admin/categories/' . $editId . '/update' : '/admin/categories/store';

$nameValue = is_string($oldInput['name'] ?? null) ? $oldInput['name'] : '';
$slugValue = is_string($oldInput['slug'] ?? null) ? $oldInput['slug'] : '';
$descriptionValue = is_string($oldInput['description'] ?? null) ? $oldInput['description'] : '';
?>
<section aria-labelledby="admin-categories-heading">
    <header class="admin-page-header">
        <div>
            <h1 id="admin-categories-heading" class="admin-page-header__title"><?= $this->e($this->t('admin.categories.title')) ?></h1>
            <p class="admin-page-header__subtitle"><?= $this->e($this->t('admin.categories.subtitle')) ?></p>
        </div>
    </header>

    <div class="admin-split-grid">
        <div class="admin-card">
            <div class="admin-card__header">
                <h2 id="category-form-heading" class="admin-card__title" data-taxonomy-heading>
                    <?= $this->e($this->t($isEditing ? 'admin.categories.edit_title' : 'admin.categories.create_title')) ?>
                </h2>
            </div>

            <div class="admin-card__body">
                <form
                    class="admin-form"
                    method="post"
                    action="<?= $this->e($formAction) ?>"
                    data-taxonomy-form
                    data-create-action="/admin/categories/store"
                    data-create-heading="<?= $this->e($this->t('admin.categories.create_title')) ?>"
                    data-edit-heading="<?= $this->e($this->t('admin.categories.edit_title')) ?>"
                    data-create-submit="<?= $this->e($this->t('action.create')) ?>"
                    data-edit-submit="<?= $this->e($this->t('action.save')) ?>"
                    novalidate
                >
                    <?= $this->csrfField() ?>

                    <div class="form-field">
                        <label for="category-name"><?= $this->e($this->t('admin.table_name')) ?></label>
                        <input
                            id="category-name"
                            class="form-input"
                            type="text"
                            name="name"
                            maxlength="120"
                            required
                            data-slug-source
                            value="<?= $this->e($nameValue) ?>"
                            <?= isset($fieldErrors['name']) ? 'aria-invalid="true" aria-describedby="category-name-error"' : '' ?>
                        >
                        <?php if (isset($fieldErrors['name'])): ?>
                            <p id="category-name-error" class="field-error"><?= $this->e($fieldErrors['name']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="category-slug"><?= $this->e($this->t('admin.table_slug')) ?></label>
                        <input
                            id="category-slug"
                            class="form-input"
                            type="text"
                            name="slug"
                            maxlength="120"
                            pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                            data-slug-target
                            data-slug-edited="<?= $isEditing || $slugValue !== '' ? 'true' : 'false' ?>"
                            value="<?= $this->e($slugValue) ?>"
                            <?= isset($fieldErrors['slug']) ? 'aria-invalid="true" aria-describedby="category-slug-error"' : '' ?>
                        >
                        <?php if (isset($fieldErrors['slug'])): ?>
                            <p id="category-slug-error" class="field-error"><?= $this->e($fieldErrors['slug']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="category-description"><?= $this->e($this->t('admin.table_description')) ?></label>
                        <textarea
                            id="category-description"
                            class="form-textarea"
                            name="description"
                            rows="3"
                            maxlength="1000"
                        ><?= $this->e($descriptionValue) ?></textarea>
                    </div>

                    <button type="submit" class="btn-primary btn-block" data-taxonomy-submit>
                        <?= $this->e($this->t($isEditing ? 'action.save' : 'action.create')) ?>
                    </button>

                    <a
                        class="btn-secondary btn-block"
                        href="/admin/categories"
                        data-taxonomy-cancel
                        <?= $isEditing ? '' : 'hidden' ?>
                    >
                        <?= $this->e($this->t('action.cancel')) ?>
                    </a>
                </form>
            </div>
        </div>

        <div class="admin-card">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col"><?= $this->e($this->t('admin.table_name')) ?></th>
                            <th scope="col"><?= $this->e($this->t('admin.table_slug')) ?></th>
                            <th scope="col"><?= $this->e($this->t('admin.table_description')) ?></th>
                            <th scope="col"><?= $this->e($this->t('admin.table_posts_count')) ?></th>
                            <th scope="col"><?= $this->e($this->t('admin.table_actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($categoryRows === []): ?>
                            <tr>
                                <td class="data-table__empty" colspan="5"><?= $this->e($this->t('admin.categories.empty')) ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($categoryRows as $row): ?>
                                <?php
                                $category = $row['category'] ?? null;
                                $postCount = (int) ($row['postCount'] ?? 0);
                                if (!$category instanceof Category) {
                                    continue;
                                }
                                ?>
                                <tr>
                                    <td class="data-table__title"><?= $this->e($category->name) ?></td>
                                    <td><code class="slug-code"><?= $this->e($category->slug) ?></code></td>
                                    <td class="comment-excerpt-cell"><?= $this->e($category->description !== '' ? $category->description : '—') ?></td>
                                    <td><span class="badge badge--neutral"><?= $this->e((string) $postCount) ?></span></td>
                                    <td>
                                        <div class="table-actions">
                                            <a
                                                class="btn-secondary btn-sm"
                                                href="/admin/categories?edit=<?= $this->e((string) $category->id) ?>"
                                                data-taxonomy-edit
                                                data-action="/admin/categories/<?= $this->e((string) $category->id) ?>/update"
                                                data-name="<?= $this->e($category->name) ?>"
                                                data-slug="<?= $this->e($category->slug) ?>"
                                                data-description="<?= $this->e($category->description) ?>"
                                            >
                                                <?= $this->e($this->t('action.edit')) ?>
                                            </a>

                                            <?php if ($postCount === 0): ?>
                                                <form
                                                    class="inline-form"
                                                    method="post"
                                                    action="/admin/categories/<?= $this->e((string) $category->id) ?>/delete"
                                                    data-confirm="<?= $this->e($this->t('admin.categories.confirm_delete', ['name' => $category->name])) ?>"
                                                >
                                                    <?= $this->csrfField() ?>
                                                    <button type="submit" class="btn-danger btn-sm"><?= $this->e($this->t('action.delete')) ?></button>
                                                </form>
                                            <?php else: ?>
                                                <button
                                                    type="button"
                                                    class="btn-secondary btn-sm"
                                                    disabled
                                                    title="<?= $this->e($this->t('admin.categories.delete_blocked_hint')) ?>"
                                                >
                                                    <?= $this->e($this->t('action.delete')) ?>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>
