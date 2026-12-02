<?php

declare(strict_types=1);

use App\Domain\Entity\Role;
use App\Domain\Entity\User;

$actor = ($currentUser ?? null) instanceof User ? $currentUser : null;
$editingUser = ($user ?? null) instanceof User ? $user : null;
$isEdit = $editingUser !== null;
$actionUrl = $isEdit ? '/admin/users/' . $editingUser->id . '/edit' : '/admin/users/create';

$roleList = is_array($roles ?? null) ? $roles : [];
$fieldErrors = is_array($errors ?? null) ? $errors : [];
$oldInput = is_array($old ?? null) ? $old : [];
$isSelf = $actor !== null && $editingUser !== null && $editingUser->id === $actor->id;
$lastActiveAdmin = (bool) ($isLastActiveAdmin ?? false);

$nameValue = is_string($oldInput['name'] ?? null) ? $oldInput['name'] : ($editingUser?->name ?? '');
$emailValue = is_string($oldInput['email'] ?? null) ? $oldInput['email'] : ($editingUser?->email ?? '');
$bioValue = is_string($oldInput['bio'] ?? null) ? $oldInput['bio'] : ($editingUser?->bio ?? '');

$selectedRoleId = isset($oldInput['role_id'])
    ? (int) $oldInput['role_id']
    : ($editingUser?->roleId ?? 0);

$rawActive = $oldInput['is_active'] ?? '';
$isActiveChecked = $oldInput !== []
    ? (is_scalar($rawActive) && in_array((string) $rawActive, ['1', 'on', 'true', 'yes'], true))
    : ($editingUser?->isActive ?? true);

$avatarUrlValue = is_string($oldInput['avatar_url'] ?? null)
    ? $oldInput['avatar_url']
    : ($editingUser?->avatarPath ?? '');

$rawRemoveAvatar = $oldInput['remove_avatar'] ?? '';
$removeAvatarChecked = $oldInput !== []
    && is_scalar($rawRemoveAvatar)
    && in_array((string) $rawRemoveAvatar, ['1', 'on', 'true', 'yes'], true);

$previewSrc = (!$removeAvatarChecked && $avatarUrlValue !== '' && !isset($fieldErrors['avatar_url']))
    ? $avatarUrlValue
    : '';
?>
<section aria-labelledby="user-form-heading">
    <header class="admin-page-header">
        <div>
            <h1 id="user-form-heading" class="admin-page-header__title">
                <?= $this->e($this->t($isEdit ? 'admin.users.edit_title' : 'admin.users.create_title')) ?>
            </h1>
            <p class="admin-page-header__subtitle"><?= $this->e($this->t('admin.users.subtitle')) ?></p>
        </div>

        <div class="admin-page-header__actions">
            <a class="btn-secondary" href="/admin/users"><?= $this->e($this->t('admin.users.back_to_list')) ?></a>
        </div>
    </header>

    <form class="post-form-layout" method="post" action="<?= $this->e($actionUrl) ?>" enctype="multipart/form-data" novalidate>
        <?= $this->csrfField() ?>

        <div class="admin-card">
            <div class="admin-card__body admin-form">
                <div class="form-field">
                    <label for="user-name"><?= $this->e($this->t('admin.users.field_name')) ?></label>
                    <input
                        id="user-name"
                        class="form-input"
                        type="text"
                        name="name"
                        maxlength="150"
                        required
                        autocomplete="name"
                        value="<?= $this->e($nameValue) ?>"
                        <?= isset($fieldErrors['name']) ? 'aria-invalid="true" aria-describedby="user-name-error"' : '' ?>
                    >
                    <?php if (isset($fieldErrors['name'])): ?>
                        <p id="user-name-error" class="field-error"><?= $this->e($fieldErrors['name']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-field">
                    <label for="user-email"><?= $this->e($this->t('admin.users.field_email')) ?></label>
                    <input
                        id="user-email"
                        class="form-input"
                        type="email"
                        name="email"
                        maxlength="255"
                        required
                        autocomplete="email"
                        value="<?= $this->e($emailValue) ?>"
                        <?= isset($fieldErrors['email']) ? 'aria-invalid="true" aria-describedby="user-email-error"' : '' ?>
                    >
                    <?php if (isset($fieldErrors['email'])): ?>
                        <p id="user-email-error" class="field-error"><?= $this->e($fieldErrors['email']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-grid form-grid--two">
                    <div class="form-field">
                        <label for="user-password"><?= $this->e($this->t('admin.users.field_password')) ?></label>
                        <input
                            id="user-password"
                            class="form-input"
                            type="password"
                            name="password"
                            minlength="8"
                            maxlength="255"
                            autocomplete="new-password"
                            <?= $isEdit ? '' : 'required' ?>
                            aria-describedby="<?= isset($fieldErrors['password']) ? 'user-password-error user-password-hint' : 'user-password-hint' ?>"
                            <?= isset($fieldErrors['password']) ? 'aria-invalid="true"' : '' ?>
                        >
                        <p id="user-password-hint" class="field-hint">
                            <?= $this->e($this->t($isEdit ? 'admin.users.password_edit_hint' : 'admin.users.password_create_hint')) ?>
                        </p>
                        <?php if (isset($fieldErrors['password'])): ?>
                            <p id="user-password-error" class="field-error"><?= $this->e($fieldErrors['password']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="user-password-confirm"><?= $this->e($this->t('admin.users.field_password_confirm')) ?></label>
                        <input
                            id="user-password-confirm"
                            class="form-input"
                            type="password"
                            name="password_confirmation"
                            minlength="8"
                            maxlength="255"
                            autocomplete="new-password"
                            <?= $isEdit ? '' : 'required' ?>
                            <?= isset($fieldErrors['password_confirmation']) ? 'aria-invalid="true" aria-describedby="user-password-confirm-error"' : '' ?>
                        >
                        <?php if (isset($fieldErrors['password_confirmation'])): ?>
                            <p id="user-password-confirm-error" class="field-error"><?= $this->e($fieldErrors['password_confirmation']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-field">
                    <label for="user-bio"><?= $this->e($this->t('admin.users.field_bio')) ?></label>
                    <textarea
                        id="user-bio"
                        class="form-textarea"
                        name="bio"
                        rows="4"
                        maxlength="1000"
                    ><?= $this->e($bioValue) ?></textarea>
                </div>
            </div>
        </div>

        <aside class="post-form-sidebar">
            <div class="admin-card">
                <div class="admin-card__header">
                    <h2 class="admin-card__title"><?= $this->e($this->t('admin.users.section_access')) ?></h2>
                </div>
                <div class="admin-card__body admin-form">
                    <div class="form-field">
                        <label for="user-role"><?= $this->e($this->t('admin.users.field_role')) ?></label>
                        <select
                            id="user-role"
                            class="form-select"
                            name="role_id"
                            required
                            <?= isset($fieldErrors['role_id']) ? 'aria-invalid="true" aria-describedby="user-role-error"' : '' ?>
                        >
                            <option value=""><?= $this->e($this->t('admin.users.select_role')) ?></option>
                            <?php foreach ($roleList as $role): ?>
                                <?php if (!$role instanceof Role) { continue; } ?>
                                <option value="<?= $this->e((string) $role->id) ?>" <?= $selectedRoleId === $role->id ? 'selected' : '' ?>>
                                    <?= $this->e($role->name) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($fieldErrors['role_id'])): ?>
                            <p id="user-role-error" class="field-error"><?= $this->e($fieldErrors['role_id']) ?></p>
                        <?php endif; ?>
                    </div>

                    <label class="form-checkbox-row" for="user-active">
                        <input
                            id="user-active"
                            type="checkbox"
                            name="is_active"
                            value="1"
                            <?= $isActiveChecked ? 'checked' : '' ?>
                            <?= isset($fieldErrors['is_active']) ? 'aria-invalid="true" aria-describedby="user-active-error"' : '' ?>
                        >
                        <span><?= $this->e($this->t('admin.users.field_active')) ?></span>
                    </label>
                    <?php if (isset($fieldErrors['is_active'])): ?>
                        <p id="user-active-error" class="field-error"><?= $this->e($fieldErrors['is_active']) ?></p>
                    <?php endif; ?>

                    <?php if ($isSelf || $lastActiveAdmin): ?>
                        <p class="field-hint">
                            <?= $this->e($this->t($isSelf ? 'admin.users.self_status_hint' : 'admin.users.error_last_admin')) ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="admin-card">
                <div class="admin-card__header">
                    <h2 class="admin-card__title"><?= $this->e($this->t('admin.users.section_avatar')) ?></h2>
                </div>
                <div class="admin-card__body admin-form">
                    <div class="avatar-preview">
                        <div
                            class="avatar-preview__frame"
                            data-avatar-preview-frame
                            data-preview-id="avatar-preview-img"
                            data-preview-class="avatar-preview__img"
                            data-preview-alt="<?= $this->e($this->t('admin.users.avatar_preview_alt')) ?>"
                        >
                            <?php if ($previewSrc !== ''): ?>
                                <img
                                    id="avatar-preview-img"
                                    class="avatar-preview__img"
                                    src="<?= $this->e($previewSrc) ?>"
                                    alt="<?= $this->e($this->t('admin.users.avatar_preview_alt')) ?>"
                                    data-avatar-preview-img
                                >
                            <?php endif; ?>
                            <span class="avatar-preview__empty" data-avatar-preview-empty <?= $previewSrc !== '' ? 'hidden' : '' ?>>
                                <?= $this->e($this->t('admin.users.avatar_preview_empty')) ?>
                            </span>
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="user-avatar-file"><?= $this->e($this->t('admin.users.field_avatar_file')) ?></label>
                        <input
                            id="user-avatar-file"
                            class="form-input"
                            type="file"
                            name="avatar"
                            accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                            data-avatar-input
                            <?= isset($fieldErrors['avatar']) ? 'aria-invalid="true" aria-describedby="user-avatar-file-error"' : '' ?>
                        >
                        <p class="field-hint"><?= $this->e($this->t('admin.posts.cover_hint')) ?></p>
                        <?php if (isset($fieldErrors['avatar'])): ?>
                            <p id="user-avatar-file-error" class="field-error"><?= $this->e($fieldErrors['avatar']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="user-avatar-url"><?= $this->e($this->t('admin.users.field_avatar_url')) ?></label>
                        <input
                            id="user-avatar-url"
                            class="form-input"
                            type="text"
                            name="avatar_url"
                            value="<?= $this->e($avatarUrlValue) ?>"
                            placeholder="/assets/img/avatars/avatar-01.svg"
                            data-avatar-url-input
                            <?= isset($fieldErrors['avatar_url']) ? 'aria-invalid="true" aria-describedby="user-avatar-url-error"' : '' ?>
                        >
                        <?php if (isset($fieldErrors['avatar_url'])): ?>
                            <p id="user-avatar-url-error" class="field-error"><?= $this->e($fieldErrors['avatar_url']) ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if ($editingUser?->avatarPath !== null): ?>
                        <label class="form-checkbox-row" for="user-remove-avatar">
                            <input id="user-remove-avatar" type="checkbox" name="remove_avatar" value="1" data-avatar-remove <?= $removeAvatarChecked ? 'checked' : '' ?>>
                            <span><?= $this->e($this->t('admin.users.remove_avatar')) ?></span>
                        </label>
                    <?php endif; ?>

                    <button type="submit" class="btn-primary btn-block">
                        <?= $this->e($this->t($isEdit ? 'action.save' : 'action.create')) ?>
                    </button>
                    <a class="btn-secondary btn-block" href="/admin/users">
                        <?= $this->e($this->t('action.cancel')) ?>
                    </a>
                </div>
            </div>
        </aside>
    </form>
</section>
