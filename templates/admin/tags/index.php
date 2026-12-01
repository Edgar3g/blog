<?php

declare(strict_types=1);

use App\Domain\Entity\Tag;

$tagRows = is_array($tags ?? null) ? $tags : [];
$fieldErrors = is_array($errors ?? null) ? $errors : [];
$oldInput = is_array($old ?? null) ? $old : [];
$editId = is_int($editingId ?? null) ? $editingId : null;
$isEditing = $editId !== null;
$formAction = $isEditing ? '/admin/tags/' . $editId . '/update' : '/admin/tags/store';

$nameValue = is_string($oldInput['name'] ?? null) ? $oldInput['name'] : '';
$slugValue = is_string($oldInput['slug'] ?? null) ? $oldInput['slug'] : '';
?>
<section aria-labelledby="admin-tags-heading">
    <header class="admin-page-header">
        <div>
            <h1 id="admin-tags-heading" class="admin-page-header__title"><?= $this->e($this->t('admin.tags.title')) ?></h1>
            <p class="admin-page-header__subtitle"><?= $this->e($this->t('admin.tags.subtitle')) ?></p>
        </div>
    </header>

    <div class="admin-split-grid">
        <div class="admin-card">
            <div class="admin-card__header">
                <h2 id="tag-form-heading" class="admin-card__title" data-taxonomy-heading>
                    <?= $this->e($this->t($isEditing ? 'admin.tags.edit_title' : 'admin.tags.create_title')) ?>
                </h2>
            </div>

            <div class="admin-card__body">
                <form
                    class="admin-form"
                    method="post"
                    action="<?= $this->e($formAction) ?>"
                    data-taxonomy-form
                    data-create-action="/admin/tags/store"
                    data-create-heading="<?= $this->e($this->t('admin.tags.create_title')) ?>"
                    data-edit-heading="<?= $this->e($this->t('admin.tags.edit_title')) ?>"
                    data-create-submit="<?= $this->e($this->t('action.create')) ?>"
                    data-edit-submit="<?= $this->e($this->t('action.save')) ?>"
                    novalidate
                >
                    <?= $this->csrfField() ?>

                    <div class="form-field">
                        <label for="tag-name"><?= $this->e($this->t('admin.table_name')) ?></label>
                        <input
                            id="tag-name"
                            class="form-input"
                            type="text"
                            name="name"
                            maxlength="120"
                            required
                            data-slug-source
                            value="<?= $this->e($nameValue) ?>"
                            <?= isset($fieldErrors['name']) ? 'aria-invalid="true" aria-describedby="tag-name-error"' : '' ?>
                        >
                        <?php if (isset($fieldErrors['name'])): ?>
                            <p id="tag-name-error" class="field-error"><?= $this->e($fieldErrors['name']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="tag-slug"><?= $this->e($this->t('admin.table_slug')) ?></label>
                        <input
                            id="tag-slug"
                            class="form-input"
                            type="text"
                            name="slug"
                            maxlength="120"
                            pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                            data-slug-target
                            data-slug-edited="<?= $isEditing || $slugValue !== '' ? 'true' : 'false' ?>"
                            value="<?= $this->e($slugValue) ?>"
                            <?= isset($fieldErrors['slug']) ? 'aria-invalid="true" aria-describedby="tag-slug-error"' : '' ?>
                        >
                        <?php if (isset($fieldErrors['slug'])): ?>
                            <p id="tag-slug-error" class="field-error"><?= $this->e($fieldErrors['slug']) ?></p>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn-primary btn-block" data-taxonomy-submit>
                        <?= $this->e($this->t($isEditing ? 'action.save' : 'action.create')) ?>
                    </button>

                    <a
                        class="btn-secondary btn-block"
                        href="/admin/tags"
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
                            <th scope="col"><?= $this->e($this->t('admin.table_posts_count')) ?></th>
                            <th scope="col"><?= $this->e($this->t('admin.table_actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($tagRows === []): ?>
                            <tr>
                                <td class="data-table__empty" colspan="4"><?= $this->e($this->t('admin.tags.empty')) ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tagRows as $row): ?>
                                <?php
                                $tag = $row['tag'] ?? null;
                                $postCount = (int) ($row['postCount'] ?? 0);
                                if (!$tag instanceof Tag) {
                                    continue;
                                }
                                ?>
                                <tr>
                                    <td class="data-table__title"><?= $this->e($tag->name) ?></td>
                                    <td><code class="slug-code"><?= $this->e($tag->slug) ?></code></td>
                                    <td><span class="badge badge--neutral"><?= $this->e((string) $postCount) ?></span></td>
                                    <td>
                                        <div class="table-actions">
                                            <a
                                                class="btn-secondary btn-sm"
                                                href="/admin/tags?edit=<?= $this->e((string) $tag->id) ?>"
                                                data-taxonomy-edit
                                                data-action="/admin/tags/<?= $this->e((string) $tag->id) ?>/update"
                                                data-name="<?= $this->e($tag->name) ?>"
                                                data-slug="<?= $this->e($tag->slug) ?>"
                                            >
                                                <?= $this->e($this->t('action.edit')) ?>
                                            </a>

                                            <form
                                                class="inline-form"
                                                method="post"
                                                action="/admin/tags/<?= $this->e((string) $tag->id) ?>/delete"
                                                data-confirm="<?= $this->e($this->t('admin.tags.confirm_delete', ['name' => $tag->name])) ?>"
                                            >
                                                <?= $this->csrfField() ?>
                                                <button type="submit" class="btn-danger btn-sm"><?= $this->e($this->t('action.delete')) ?></button>
                                            </form>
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
