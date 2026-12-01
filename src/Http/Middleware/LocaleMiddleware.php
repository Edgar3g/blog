<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Translator;
use App\Domain\Enum\Locale;
use Throwable;

final class LocaleMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Session $session,
        private readonly Translator $translator,
        private readonly Config $config,
        private readonly Database $database,
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        $persistCookie = null;
        $defaultLocale = $this->resolveDefaultLocale();
        $this->translator->setDefaultLocale($defaultLocale);

        $queryLang = $request->query('lang');
        $locale = is_string($queryLang) ? Locale::tryFromInput($queryLang) : null;

        if ($locale !== null) {
            $this->session->set('locale', $locale->value);
            $persistCookie = $locale->value;
        } else {
            $sessionLang = $this->session->get('locale');
            $locale = is_string($sessionLang) ? Locale::tryFromInput($sessionLang) : null;

            if ($locale === null) {
                $cookieLang = $request->cookie('locale');
                $locale = is_string($cookieLang) ? Locale::tryFromInput($cookieLang) : null;
            }

            if ($locale === null) {
                $locale = $defaultLocale;
            }
        }

        $this->translator->setLocale($locale);
        $request = $request->withAttribute('locale', $locale);

        $response = $next($request);

        if ($persistCookie !== null) {
            $cookie = sprintf(
                'locale=%s; Path=/; Max-Age=2592000; SameSite=Lax; HttpOnly%s',
                rawurlencode($persistCookie),
                $request->isHttps() ? '; Secure' : ''
            );
            $response = $response->withAddedHeader('Set-Cookie', $cookie);
        }

        return $response;
    }

    private function resolveDefaultLocale(): Locale
    {
        try {
            $dbDefault = $this->database->fetchColumn(
                "SELECT value FROM settings WHERE key = 'default_locale' LIMIT 1"
            );
            if (is_string($dbDefault)) {
                $parsed = Locale::tryFromInput($dbDefault);
                if ($parsed !== null) {
                    return $parsed;
                }
            }
        } catch (Throwable) {
        }

        $configDefault = (string) $this->config->get('app.default_locale', 'en');
        return Locale::tryFromInput($configDefault) ?? Locale::En;
    }
}
