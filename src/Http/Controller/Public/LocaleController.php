<?php

declare(strict_types=1);

namespace App\Http\Controller\Public;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Domain\Enum\Locale;

final class LocaleController
{
    public function __construct(private readonly Session $session)
    {
    }

    public function switch(Request $request): Response
    {
        $rawCode = $request->route('code') ?? $request->input('lang');
        $locale = is_string($rawCode) ? Locale::tryFromInput($rawCode) : null;

        if ($locale === null) {
            throw HttpException::badRequest('Unsupported locale.');
        }

        $this->session->set('locale', $locale->value);

        $target = $this->resolveSafeRedirect($request);
        $cookie = sprintf(
            'locale=%s; Path=/; Max-Age=2592000; SameSite=Lax; HttpOnly%s',
            rawurlencode($locale->value),
            $request->isHttps() ? '; Secure' : ''
        );

        return Response::redirect($target)->withAddedHeader('Set-Cookie', $cookie);
    }

    private function resolveSafeRedirect(Request $request): string
    {
        $redirect = $request->input('redirect');
        if (is_string($redirect) && $this->isRelativePath($redirect)) {
            return $redirect;
        }

        $referer = $request->header('referer');
        if ($referer !== null) {
            $parsed = parse_url($referer);
            if (is_array($parsed)) {
                $host = $parsed['host'] ?? null;
                $requestHost = $request->header('host');
                $hostOnly = $requestHost !== null ? explode(':', $requestHost)[0] : null;

                if ($host === null || ($hostOnly !== null && strcasecmp($host, $hostOnly) === 0)) {
                    $path = $parsed['path'] ?? '/';
                    $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
                    $candidate = $path . $query;
                    if ($this->isRelativePath($candidate)) {
                        return $candidate;
                    }
                }
            }
        }

        return '/';
    }

    private function isRelativePath(string $path): bool
    {
        return preg_match('#^/(?![/\\\\])[^\x00-\x1f\x7f]*$#', $path) === 1;
    }
}
