<?php

declare(strict_types=1);

$fieldErrors = is_array($errors ?? null) ? $errors : [];
$oldValues = is_array($old ?? null) ? $old : [];
$isEnabled = !empty($registrationEnabled);
?>
<section class="auth-card" aria-labelledby="register-heading">
    <p class="auth-card__badge"><?= $this->e($this->t('auth.register_badge')) ?></p>
    <h1 id="register-heading" class="auth-card__title"><?= $this->e($this->t('auth.register_title')) ?></h1>
    <p class="auth-card__subtitle"><?= $this->e($this->t('auth.register_subtitle')) ?></p>

    <?php if (!$isEnabled): ?>
        <div class="flash flash--warning" role="status">
            <span><?= $this->e($this->t('auth.registration_disabled')) ?></span>
        </div>
    <?php else: ?>
        <form class="admin-form" method="post" action="/register">
            <?= $this->csrfField() ?>

            <div class="form-field">
                <label for="register-name"><?= $this->e($this->t('auth.name_label')) ?></label>
                <input
                    class="form-input"
                    id="register-name"
                    name="name"
                    type="text"
                    maxlength="120"
                    autocomplete="name"
                    placeholder="<?= $this->e($this->t('auth.name_placeholder')) ?>"
                    value="<?= $this->e($oldValues['name'] ?? '') ?>"
                    required
                >
                <?php if (isset($fieldErrors['name'])): ?>
                    <p class="field-error"><?= $this->e($fieldErrors['name']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label for="register-email"><?= $this->e($this->t('auth.email_label')) ?></label>
                <input
                    class="form-input"
                    id="register-email"
                    name="email"
                    type="email"
                    maxlength="255"
                    autocomplete="email"
                    placeholder="<?= $this->e($this->t('auth.email_placeholder')) ?>"
                    value="<?= $this->e($oldValues['email'] ?? '') ?>"
                    required
                >
                <?php if (isset($fieldErrors['email'])): ?>
                    <p class="field-error"><?= $this->e($fieldErrors['email']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label for="register-password"><?= $this->e($this->t('auth.password_label')) ?></label>
                <input
                    class="form-input"
                    id="register-password"
                    name="password"
                    type="password"
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="<?= $this->e($this->t('auth.password_placeholder')) ?>"
                    required
                >
                <p class="field-hint"><?= $this->e($this->t('auth.password_min_hint')) ?></p>
                <?php if (isset($fieldErrors['password'])): ?>
                    <p class="field-error"><?= $this->e($fieldErrors['password']) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-field">
                <label for="register-password-confirm"><?= $this->e($this->t('auth.password_confirm_label')) ?></label>
                <input
                    class="form-input"
                    id="register-password-confirm"
                    name="password_confirmation"
                    type="password"
                    minlength="8"
                    autocomplete="new-password"
                    data-match="password"
                    data-match-message="<?= $this->e($this->t('auth.error_password_mismatch')) ?>"
                    placeholder="<?= $this->e($this->t('auth.password_placeholder')) ?>"
                    required
                >
                <?php if (isset($fieldErrors['password_confirmation'])): ?>
                    <p class="field-error"><?= $this->e($fieldErrors['password_confirmation']) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn-primary btn-block"><?= $this->e($this->t('auth.register_submit')) ?></button>
        </form>
    <?php endif; ?>

    <p class="auth-card__switch">
        <?= $this->e($this->t('auth.has_account')) ?>
        <a href="/login"><?= $this->e($this->t('auth.login_link')) ?></a>
    </p>
</section>
