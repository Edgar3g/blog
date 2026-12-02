<?php

declare(strict_types=1);

use App\Domain\Entity\Permission;
use App\Domain\Entity\Role;

$editingRole = ($role ?? null) instanceof Role ? $role : null;
$isEdit = $editingRole !== null;
$actionUrl = $isEdit ? '/admin/roles/' . $editingRole->id . '/edit' : '/admin/roles/create';

$permissionGroups = is_array($groupedPermissions ?? null) ? $groupedPermissions : [];
$fieldErrors = is_array($errors ?? null) ? $errors : [];
$oldInput = is_array($old ?? null) ? $old : [];

$nameValue = is_string($oldInput['name'] ?? null) ? $oldInput['name'] : ($editingRole?->name ?? '');
$slugValue = is_string($oldInput['slug'] ?? null) ? $oldInput['slug'] : ($editingRole?->slug ?? '');
$descriptionValue = is_string($oldInput['description'] ?? null) ? $oldInput['description'] : ($editingRole?->description ?? '');

$hasOldPermissions = $oldInput !== [];
$selectedPermissionIds = [];
if ($hasOldPermissions) {
    $rawPermissionIds = is_array($oldInput['permission_ids'] ?? null) ? $oldInput['permission_ids'] : [];
    $selectedPermissionIds = array_map('intval', array_filter($rawPermissionIds, 'is_scalar'));
}
$assignedSlugs = $editingRole?->permissionSlugs ?? [];
$isSystemRole = $editingRole?->isSystem ?? false;
$isAdminRole = $editingRole?->slug === 'admin';
?>
<section aria-labelledby="role-form-heading">
    <header class="admin-page-header">
        <div>
            <h1 id="role-form-heading" class="admin-page-header__title">
                <?= $this->e($this->t($isEdit ? 'admin.roles.edit_title' : 'admin.roles.create_title')) ?>
            </h1>
            <p class="admin-page-header__subtitle"><?= $this->e($this->t('admin.roles.subtitle')) ?></p>
        </div>

        <div class="admin-page-header__actions">
            <a class="btn-secondary" href="/admin/roles"><?= $this->e($this->t('admin.roles.back_to_list')) ?></a>
        </div>
    </header>

    <form class="admin-form" method="post" action="<?= $this->e($actionUrl) ?>" novalidate>
        <?= $this->csrfField() ?>

        <div class="admin-card">
            <div class="admin-card__body admin-form">
                <div class="form-grid form-grid--two">
                    <div class="form-field">
                        <label for="role-name"><?= $this->e($this->t('admin.roles.field_name')) ?></label>
                        <input
                            id="role-name"
                            class="form-input"
                            type="text"
                            name="name"
                            maxlength="120"
                            required
                            data-slug-source
                            value="<?= $this->e($nameValue) ?>"
                            <?= isset($fieldErrors['name']) ? 'aria-invalid="true" aria-describedby="role-name-error"' : '' ?>
                        >
                        <?php if (isset($fieldErrors['name'])): ?>
                            <p id="role-name-error" class="field-error"><?= $this->e($fieldErrors['name']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="role-slug"><?= $this->e($this->t('admin.roles.field_slug')) ?></label>
                        <input
                            id="role-slug"
                            class="form-input"
                            type="text"
                            name="slug"
                            maxlength="64"
                            pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                            data-slug-target
                            data-slug-edited="<?= $isEdit || $slugValue !== '' ? 'true' : 'false' ?>"
                            value="<?= $this->e($slugValue) ?>"
                            <?= $isSystemRole ? 'readonly' : '' ?>
                            <?= isset($fieldErrors['slug']) ? 'aria-invalid="true" aria-describedby="role-slug-error"' : ($isSystemRole ? 'aria-describedby="role-slug-hint"' : '') ?>
                        >
                        <?php if ($isSystemRole): ?>
                            <p id="role-slug-hint" class="field-hint"><?= $this->e($this->t('admin.roles.slug_system_hint')) ?></p>
                        <?php endif; ?>
                        <?php if (isset($fieldErrors['slug'])): ?>
                            <p id="role-slug-error" class="field-error"><?= $this->e($fieldErrors['slug']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-field">
                    <label for="role-description"><?= $this->e($this->t('admin.roles.field_description')) ?></label>
                    <textarea
                        id="role-description"
                        class="form-textarea"
                        name="description"
                        rows="3"
                        maxlength="1000"
                    ><?= $this->e($descriptionValue) ?></textarea>
                </div>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><?= $this->e($this->t('admin.roles.section_permissions')) ?></h2>
                <div class="table-actions">
                    <button type="button" class="btn-secondary btn-sm" data-perm-select-all="true">
                        <?= $this->e($this->t('admin.roles.select_all')) ?>
                    </button>
                    <button type="button" class="btn-ghost btn-sm" data-perm-select-all="false">
                        <?= $this->e($this->t('admin.roles.deselect_all')) ?>
                    </button>
                </div>
            </div>

            <div class="admin-card__body admin-form">
                <?php if ($isAdminRole): ?>
                    <p class="field-hint"><?= $this->e($this->t('admin.roles.admin_locked_hint')) ?></p>
                <?php endif; ?>

                <?php if (isset($fieldErrors['permissions'])): ?>
                    <div class="flash flash--error" role="alert">
                        <span><?= $this->e($fieldErrors['permissions']) ?></span>
                    </div>
                <?php endif; ?>

                <div class="permission-matrix" data-permission-matrix>
                    <?php foreach ($permissionGroups as $groupKey => $groupPermissions): ?>
                        <?php if (!is_array($groupPermissions) || $groupPermissions === []) { continue; } ?>
                        <fieldset class="permission-group" data-perm-group="<?= $this->e((string) $groupKey) ?>">
                            <legend class="permission-group__legend">
                                <?= $this->e($this->t('admin.roles.group_' . $groupKey)) ?>
                            </legend>

                            <div class="permission-group__header">
                                <label class="form-checkbox-row permission-group__toggle">
                                    <input
                                        type="checkbox"
                                        data-perm-group-toggle="<?= $this->e((string) $groupKey) ?>"
                                    >
                                    <span><?= $this->e($this->t('admin.roles.toggle_group')) ?></span>
                                </label>
                            </div>

                            <div class="permission-group__items">
                                <?php foreach ($groupPermissions as $permission): ?>
                                    <?php if (!$permission instanceof Permission) { continue; } ?>
                                    <?php
                                    $isChecked = $hasOldPermissions
                                        ? in_array($permission->id, $selectedPermissionIds, true)
                                        : in_array($permission->slug, $assignedSlugs, true);
                                    ?>
                                    <label class="permission-item">
                                        <input
                                            type="checkbox"
                                            name="permission_ids[]"
                                            value="<?= $this->e((string) $permission->id) ?>"
                                            data-perm-item="<?= $this->e((string) $groupKey) ?>"
                                            <?= $isChecked ? 'checked' : '' ?>
                                        >
                                        <span class="permission-item__meta">
                                            <span class="permission-item__label"><?= $this->e($this->t('perm.' . $permission->slug)) ?></span>
                                            <code class="slug-code"><?= $this->e($permission->slug) ?></code>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>
                    <?php endforeach; ?>
                </div>

                <div class="admin-form__actions">
                    <button type="submit" class="btn-primary">
                        <?= $this->e($this->t($isEdit ? 'action.save' : 'action.create')) ?>
                    </button>
                    <a class="btn-secondary" href="/admin/roles">
                        <?= $this->e($this->t('action.cancel')) ?>
                    </a>
                </div>
            </div>
        </div>
    </form>
</section>
