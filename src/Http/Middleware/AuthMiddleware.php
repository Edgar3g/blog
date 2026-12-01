<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Service\AuthService;
use App\Service\AuthorizationService;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly AuthorizationService $authorization,
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        $user = $this->auth->currentUser();
        if ($user === null) {
            if ($request->wantsJson()) {
                return Response::json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $target = $request->fullUri();
            if ($this->isSafeRedirectTarget($target)) {
                return Response::redirect('/login?redirect=' . rawurlencode($target));
            }

            return Response::redirect('/login');
        }

        $request = $request
            ->withAttribute('auth_user', $user)
            ->withAttribute('authorization_service', $this->authorization);

        return $next($request);
    }

    private function isSafeRedirectTarget(string $target): bool
    {
        if (preg_match('#^/(?![/\\\\])[^\x00-\x1f\x7f]*$#', $target) !== 1) {
            return false;
        }

        $parsedPath = parse_url($target, PHP_URL_PATH);
        if (!is_string($parsedPath)) {
            return false;
        }

        $path = rtrim($parsedPath, '/') ?: '/';

        return !in_array($path, ['/login', '/register', '/logout'], true);
    }
}
