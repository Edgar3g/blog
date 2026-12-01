<?php

declare(strict_types=1);

use App\Domain\Entity\Role;
use App\Domain\Entity\User;

$actor = ($currentUser ?? null) instanceof User ? $currentUser : null;
$userList = is_array($users ?? null) ? $users : [];
$roleList = is_array($roles ?? null) ? $roles : [];
$adminRoleIds = is_array($adminManagerRoleIds ?? null) ? $adminManagerRoleIds : [];
$adminManagersCount = (int) ($activeAdminManagersCount ?? 0);
$activeFilters = is_array($filters ?? null) ? $filters : [
    'q' => '',
    'role_id' => '',
    'status' => '',
];
$hasFilters = ($activeFilters['q'] ?? '') !== ''
    || ($activeFilters['role_id'] ?? '') !== ''
    || ($activeFilters['status'] ?? '') !== '';
?>
<section aria-labelledby="admin-users-heading">
    <header class="admin-page-header">
        <div>
            <h1 id="admin-users-heading" class="admin-page-header__title"><?= $this->e($this->t('admin.users.title')) ?></h1>
            <p class="admin-page-header__subtitle"><?= $this->e($this->t('admin.users.subtitle')) ?></p>
        </div>

        <div class="admin-page-header__actions">
            <a class="btn-primary" href="/admin/users/create"><?= $this->e($this->t('admin.users.new_user')) ?></a>
        </div>
    </header>

    <div class="admin-card">
        <div class="admin-card__header">
            <form class="admin-toolbar admin-toolbar__filters" method="get" action="/admin/users" role="search">
                <div class="admin-toolbar__search">
                    <label class="sr-only" for="users-filter-q"><?= $this->e($this->t('action.search')) ?></label>
                    <input
                        id="users-filter-q"
                        class="form-input"
                        type="search"
                        name="q"
                        value="<?= $this->e($activeFilters['q'] ?? '') ?>"
                        placeholder="<?= $this->e($this->t('admin.users.search_placeholder')) ?>"
                    >
                </div>

                <label class="sr-only" for="users-filter-role"><?= $this->e($this->t('admin.table_role')) ?></label>
                <select id="users-filter-role" class="form-select" name="role_id" aria-label="<?= $this->e($this->t('admin.table_role')) ?>">
                    <option value=""><?= $this->e($this->t('admin.users.all_roles')) ?></option>
                    <?php foreach ($roleList as $role): ?>
                        <?php if (!$role instanceof Role) { continue; } ?>
                        <option value="<?= $this->e((string) $role->id) ?>" <?= ($activeFilters['role_id'] ?? '') === (string) $role->id ? 'selected' : '' ?>>
                            <?= $this->e($role->name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label class="sr-only" for="users-filter-status"><?= $this->e($this->t('admin.table_status')) ?></label>
                <select id="users-filter-status" class="form-select" name="status" aria-label="<?= $this->e($this->t('admin.table_status')) ?>">
                    <option value=""><?= $this->e($this->t('admin.users.all_statuses')) ?></option>
                    <option value="active" <?= ($activeFilters['status'] ?? '') === 'active' ? 'selected' : '' ?>>
                        <?= $this->e($this->t('status.active')) ?>
                    </option>
                    <option value="inactive" <?= ($activeFilters['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>
                        <?= $this->e($this->t('status.inactive')) ?>
                    </option>
                </select>

                <button type="submit" class="btn-secondary"><?= $this->e($this->t('action.filter')) ?></button>

                <?php if ($hasFilters): ?>
                    <a class="btn-ghost" href="/admin/users"><?= $this->e($this->t('admin.clear_filters')) ?></a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col"><?= $this->e($this->t('admin.table_user')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_role')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_status')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_posts_count')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_joined')) ?></th>
                        <th scope="col"><?= $this->e($this->t('admin.table_actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($userList === []): ?>
                        <tr>
                            <td class="data-table__empty" colspan="6"><?= $this->e($this->t('admin.users.empty')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($userList as $listedUser): ?>
                            <?php if (!$listedUser instanceof User) { continue; } ?>
                            <?php
                            $avatarSrc = $listedUser->avatarPath ?? '/assets/img/avatars/avatar-01.svg';
                            $isSelf = $actor !== null && $listedUser->id === $actor->id;
                            $isLastAdmin = $adminManagersCount <= 1
                                && $listedUser->isActive
                                && in_array($listedUser->roleId, $adminRoleIds, true);
                            $hasPosts = $listedUser->postCount > 0;
                            $deleteBlockedReason = null;
                            if ($isSelf) {
                                $deleteBlockedReason = $this->t('admin.users.error_cannot_delete_self');
                            } elseif ($isLastAdmin) {
                                $deleteBlockedReason = $this->t('admin.users.error_last_admin');
                            } elseif ($hasPosts) {
                                $deleteBlockedReason = $this->t('admin.users.delete_blocked_posts');
                            }
                            ?>
                            <tr>
                                <td>
                                    <div class="table-title-cell">
                                        <img class="table-avatar" src="<?= $this->e($avatarSrc) ?>" alt="" width="40" height="40" loading="lazy">
                                        <div class="table-title-stack">
                                            <span class="data-table__title">
                                                <?= $this->e($listedUser->name) ?>
                                                <?php if ($isSelf): ?>
                                                    <span class="badge badge--neutral"><?= $this->e($this->t('admin.users.you_badge')) ?></span>
                                                <?php endif; ?>
                                            </span>
                                            <span class="comment-author-email"><?= $this->e($listedUser->email) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge--primary"><?= $this->e($listedUser->roleName ?? '—') ?></span>
                                </td>
                                <td>
                                    <span class="badge status-pill--<?= $listedUser->isActive ? 'active' : 'inactive' ?>">
                                        <?= $this->e($this->t($listedUser->isActive ? 'status.active' : 'status.inactive')) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge--neutral"><?= $this->e((string) $listedUser->postCount) ?></span>
                                </td>
                                <td><?= $this->e($this->formatDate($listedUser->createdAt)) ?></td>
                                <td>
                                    <div class="table-actions">
                                        <a class="btn-secondary btn-sm" href="/admin/users/<?= $this->e((string) $listedUser->id) ?>/edit">
                                            <?= $this->e($this->t('action.edit')) ?>
                                        </a>

                                        <?php if ($deleteBlockedReason === null): ?>
                                            <form
                                                class="inline-form"
                                                method="post"
                                                action="/admin/users/<?= $this->e((string) $listedUser->id) ?>/delete"
                                                data-confirm="<?= $this->e($this->t('admin.users.confirm_delete', ['name' => $listedUser->name])) ?>"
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

        <?= $this->partial('partials/admin_pagination', [
            'page' => $page ?? 1,
            'totalPages' => $totalPages ?? 1,
            'totalItems' => $total ?? 0,
            'perPage' => $perPage ?? 15,
            'shownCount' => count($userList),
            'basePath' => '/admin/users',
            'queryParams' => $activeFilters,
        ]) ?>
    </div>
</section>
