<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Domain\Entity\User;
use App\Service\AuthorizationService;

final class PermissionMiddleware implements MiddlewareInterface
{
    /** @var list<string> */
    private array $requiredPermissions;

    public function __construct(string ...$permissions)
    {
        $this->requiredPermissions = array_values($permissions);
    }

    public function process(Request $request, callable $next): Response
    {
        $user = $request->attribute('auth_user');
        if (!$user instanceof User) {
            throw HttpException::unauthorized();
        }

        $authorization = $request->attribute('authorization_service');
        if (!$authorization instanceof AuthorizationService) {
            $authorization = new AuthorizationService();
        }

        if ($this->requiredPermissions !== [] && !$authorization->hasAnyPermission($user, $this->requiredPermissions)) {
            throw HttpException::forbidden();
        }

        return $next($request);
    }
}
