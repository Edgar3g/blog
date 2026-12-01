<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\HttpException;
use App\Domain\Entity\User;

final class AuthorizationService
{
    public function hasPermission(User $user, string $permission): bool
    {
        return $user->isActive && $user->hasPermission($permission);
    }

    /**
     * @param list<string> $permissions
     */
    public function hasAnyPermission(User $user, array $permissions): bool
    {
        return $user->isActive && $user->hasAnyPermission($permissions);
    }

    public function canAccessAdmin(User $user): bool
    {
        return $this->hasPermission($user, 'admin.access');
    }

    public function requirePermission(User $user, string $permission): void
    {
        if (!$this->hasPermission($user, $permission)) {
            throw HttpException::forbidden();
        }
    }
}
