<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;

final class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Csrf $csrf,
        private readonly Translator $translator,
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $postToken = $request->post('_token');
        $submittedToken = is_string($postToken) ? $postToken : $request->header('x-csrf-token');

        if (!$this->csrf->verify(is_string($submittedToken) ? $submittedToken : null)) {
            throw HttpException::forbidden($this->translator->translate('error.invalid_csrf'));
        }

        return $next($request);
    }
}
