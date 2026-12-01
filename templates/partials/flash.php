<?php

declare(strict_types=1);

$messages = is_array($flashes ?? null) ? $flashes : [];
if ($messages === []) {
    return;
}
?>
<div class="flash-stack" aria-live="polite">
    <?php foreach ($messages as $type => $message): ?>
        <?php
        $safeType = in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info';
        $role = $safeType === 'error' ? 'alert' : 'status';
        ?>
        <div class="flash flash--<?= $this->e($safeType) ?>" role="<?= $this->e($role) ?>">
            <span><?= $this->e($message) ?></span>
            <button
                type="button"
                class="flash__close"
                data-flash-dismiss
                aria-label="<?= $this->e($this->t('action.dismiss')) ?>"
            >&times;</button>
        </div>
    <?php endforeach; ?>
</div>
