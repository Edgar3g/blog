<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    private bool $started = false;

    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config = [])
    {
    }

    public function start(): void
    {
        if ($this->started || session_status() === PHP_SESSION_ACTIVE) {
            $this->started = true;
            return;
        }

        if (headers_sent()) {
            return;
        }

        $name = (string) ($this->config['name'] ?? 'nosso_blog_session');
        $lifetime = $this->defaultLifetime();
        $samesite = (string) ($this->config['samesite'] ?? 'Lax');
        $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

        ini_set('session.gc_maxlifetime', (string) max($lifetime, 2592000));
        session_name($name);
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => $samesite,
        ]);

        session_start();
        $this->started = true;
    }

    public function defaultLifetime(): int
    {
        return max(60, (int) ($this->config['lifetime'] ?? 7200));
    }

    public function isStarted(): bool
    {
        return $this->started || session_status() === PHP_SESSION_ACTIVE;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->ensureStarted();
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->ensureStarted();
        $_SESSION[$key] = $value;
    }

    public function has(string $key): bool
    {
        $this->ensureStarted();
        return array_key_exists($key, $_SESSION);
    }

    public function remove(string $key): void
    {
        $this->ensureStarted();
        unset($_SESSION[$key]);
    }

    public function setFlash(string $key, mixed $value): void
    {
        $this->ensureStarted();
        $_SESSION['_flash'][$key] = $value;
    }

    public function getFlash(string $key, mixed $default = null): mixed
    {
        $this->ensureStarted();
        if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
            return $default;
        }

        if (!array_key_exists($key, $_SESSION['_flash'])) {
            return $default;
        }

        $value = $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    public function flash(string $key, mixed $value = null): mixed
    {
        if ($value !== null) {
            $this->setFlash($key, $value);
            return $value;
        }

        return $this->getFlash($key);
    }

    public function regenerate(bool $deleteOldSession = true, ?int $cookieLifetime = null): void
    {
        $this->ensureStarted();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id($deleteOldSession);

            if ($cookieLifetime !== null && !headers_sent()) {
                $sessionId = session_id();
                $cookieName = session_name();
                if (is_string($sessionId) && $sessionId !== '' && is_string($cookieName) && $cookieName !== '') {
                    $otherCookies = [];
                    $sessionCookiePattern = '/^Set-Cookie:\s*' . preg_quote($cookieName, '/') . '=/i';
                    foreach (headers_list() as $headerLine) {
                        if (stripos($headerLine, 'Set-Cookie:') === 0 && preg_match($sessionCookiePattern, $headerLine) !== 1) {
                            $otherCookies[] = $headerLine;
                        }
                    }
                    header_remove('Set-Cookie');
                    foreach ($otherCookies as $headerLine) {
                        header($headerLine, false);
                    }

                    $params = session_get_cookie_params();
                    setcookie(
                        $cookieName,
                        $sessionId,
                        [
                            'expires' => $cookieLifetime > 0 ? time() + $cookieLifetime : 0,
                            'path' => $params['path'] ?: '/',
                            'domain' => $params['domain'] ?: '',
                            'secure' => (bool) $params['secure'],
                            'httponly' => (bool) $params['httponly'],
                            'samesite' => $params['samesite'] ?: 'Lax',
                        ]
                    );
                }
            }
        }
    }

    public function destroy(): void
    {
        $this->ensureStarted();
        $_SESSION = [];

        if (ini_get('session.use_cookies') && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'] ?: '/',
                    'domain' => $params['domain'] ?: '',
                    'secure' => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax',
                ]
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        $this->started = false;
    }

    private function ensureStarted(): void
    {
        if (!$this->isStarted()) {
            $this->start();
        }
    }
}
