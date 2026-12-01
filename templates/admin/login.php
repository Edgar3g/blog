<?php

declare(strict_types=1);

$fieldErrors = is_array($errors ?? null) ? $errors : [];
$oldValues = is_array($old ?? null) ? $old : [];
$redirectValue = is_string($redirectTo ?? null) ? $redirectTo : '';
$rememberChecked = !empty($oldValues['remember']);
?>
<section class="auth-card" aria-labelledby="login-heading">
    <p class="auth-card__badge"><?= $this->e($this->t('auth.badge')) ?></p>
    <h1 id="login-heading" class="auth-card__title"><?= $this->e($this->t('auth.login_title')) ?></h1>
    <p class="auth-card__subtitle"><?= $this->e($this->t('auth.login_subtitle')) ?></p>

    <?php if (isset($fieldErrors['form']) && is_string($fieldErrors['form'])): ?>
        <div class="flash flash--error" role="alert">
            <span><?= $this->e($fieldErrors['form']) ?></span>
        </div>
    <?php endif; ?>

    <form class="admin-form" method="post" action="/login">
        <?= $this->csrfField() ?>
        <?php if ($redirectValue !== ''): ?>
            <input type="hidden" name="redirect" value="<?= $this->e($redirectValue) ?>">
        <?php endif; ?>

        <div class="form-field">
            <label for="login-email"><?= $this->e($this->t('auth.email_label')) ?></label>
            <input
                class="form-input"
                id="login-email"
                name="email"
                type="email"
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
            <label for="login-password"><?= $this->e($this->t('auth.password_label')) ?></label>
            <input
                class="form-input"
                id="login-password"
                name="password"
                type="password"
                autocomplete="current-password"
                placeholder="<?= $this->e($this->t('auth.password_placeholder')) ?>"
                required
            >
            <?php if (isset($fieldErrors['password'])): ?>
                <p class="field-error"><?= $this->e($fieldErrors['password']) ?></p>
            <?php endif; ?>
        </div>

        <label class="form-checkbox-row" for="login-remember">
            <input
                id="login-remember"
                name="remember"
                type="checkbox"
                value="1"
                <?= $rememberChecked ? 'checked' : '' ?>
            >
            <span><?= $this->e($this->t('auth.remember_me')) ?></span>
        </label>

        <button type="submit" class="btn-primary btn-block"><?= $this->e($this->t('auth.login_submit')) ?></button>
    </form>

    <?php if (!empty($registrationEnabled)): ?>
        <p class="auth-card__switch">
            <?= $this->e($this->t('auth.no_account')) ?>
            <a href="/register"><?= $this->e($this->t('auth.register_link')) ?></a>
        </p>
    <?php endif; ?>
</section>
