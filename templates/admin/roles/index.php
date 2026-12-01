<?php

declare(strict_types=1);

use App\Domain\Entity\Role;

$roleRows = is_array($rolesWithCounts ?? null) ? $rolesWithCounts : [];
$totalPermissions = max(0, (int) ($totalPermissionsCount ?? 0));
?>
<section aria-labelledby="admin-roles-heading">
    <header class="admin-page-header">
        <div>
            <h1 id="admin-roles-heading" class="admin-page-header__title"><?= $this->e($this->t('admin.roles.title')) ?></h1>
            <p class="admin-page-header__subtitle"><?= $this->e($this->t('admin.roles.subtitle')) ?></p>
        </div>

        <div class="admin-page-header__actions">
            <a class="btn-primary" href="/admin/roles/create"><?= $this->e($this->t('admin.roles.new_role')) ?></a>
        </div>
    </header>

    <div class="admin-card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col"><?= $this->e($this->t('admin.table_name')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_slug')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.roles.table_permissions')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.roles.table_users')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($roleRows === []): ?>
                        <tr>
                            <td class="data-table__empty" colspan="5"><?= $this->e($this->t('admin.roles.empty')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($roleRows as $row): ?>
                            <?php
                            $role = $row['role'] ?? null;
                            $usersCount = (int) ($row['userCount'] ?? 0);
                            if (!$role instanceof Role) {
                                continue;
                            }
                            $deleteBlockedReason = null;
                            if ($role->isSystem) {
                                $deleteBlockedReason = $this->t('admin.roles.delete_blocked_system');
                            } elseif ($usersCount > 0) {
                                $deleteBlockedReason = $this->t('admin.roles.delete_blocked_users');
                            }
                            ?>
                            <tr>
                                <td>
                                    <div class="table-title-stack">
                                        <span class="data-table__title">
                                            <?= $this->e($role->name) ?>
                                            <?php if ($role->isSystem): ?>
                                                <span class="badge badge--primary"><?= $this->e($this->t('admin.roles.system_badge')) ?></span>
                                            <?php endif; ?>
                                        </span>
                                        <?php if ($role->description !== ''): ?>
                                            <span class="comment-author-email"><?= $this->e($role->description) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td><code class="slug-code"><?= $this->e($role->slug) ?></code></td>
                                <td>
                                    <span class="badge badge--neutral">
                                        <?= $this->e(count($role->permissionSlugs) . ($totalPermissions > 0 ? ' / ' . $totalPermissions : '')) ?>
                                    </span>
                                </td>
                                <td><span class="badge badge--neutral"><?= $this->e((string) $usersCount) ?></span></td>
                                <td>
                                    <div class="table-actions">
                                        <a class="btn-secondary btn-sm" href="/admin/roles/<?= $this->e((string) $role->id) ?>/edit">
                                            <?= $this->e($this->t('action.edit')) ?>
                                        </a>

                                        <?php if ($deleteBlockedReason === null): ?>
                                            <form
                                                class="inline-form"
                                                method="post"
                                                action="/admin/roles/<?= $this->e((string) $role->id) ?>/delete"
                                                data-confirm="<?= $this->e($this->t('admin.roles.confirm_delete', ['name' => $role->name])) ?>"
                                            >
                                                <?= $this->csrfField() ?>
                                                <button type="submit" class="btn-danger btn-sm"><?= $this->e($this->t('action.delete')) ?></button>
                                            </form>
                                        <?php else: ?>
                                            <button
                                                type="button"
                                                class="btn-secondary btn-sm"
                                                disabled
                                                title="<?= $this->e($deleteBlockedReason) ?>"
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
</section>
