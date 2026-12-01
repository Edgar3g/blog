<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Csrf;
use App\Core\Session;
use App\Domain\Entity\User;
use App\Repository\Contract\RoleRepositoryInterface;
use App\Repository\Contract\UserRepositoryInterface;
use RuntimeException;

final class AuthService
{
    private const string SESSION_USER_KEY = 'auth_user_id';
    private const string SESSION_EXPIRES_KEY = 'auth_expires_at';
    private const string SESSION_REMEMBER_KEY = 'auth_remember';
    private const int REMEMBER_LIFETIME = 2592000;
    private const string DUMMY_HASH = '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy';

    private ?User $cachedUser = null;
    private bool $userLoaded = false;

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly RoleRepositoryInterface $roles,
        private readonly SettingService $settings,
        private readonly Session $session,
        private readonly Csrf $csrf,
    ) {
    }

    public function currentUser(): ?User
    {
        if ($this->userLoaded) {
            return $this->cachedUser;
        }

        $this->userLoaded = true;
        $rawId = $this->session->get(self::SESSION_USER_KEY);
        if (!is_int($rawId) && !(is_string($rawId) && ctype_digit($rawId))) {
            return null;
        }

        $expiresAt = $this->session->get(self::SESSION_EXPIRES_KEY);
        if (!is_int($expiresAt) || $expiresAt <= time()) {
            $this->clearAuthSession();
            return null;
        }

        $userId = (int) $rawId;
        if ($userId <= 0) {
            $this->clearAuthSession();
            return null;
        }

        $user = $this->users->findById($userId);
        if ($user === null || !$user->isActive) {
            $this->clearAuthSession();
            return null;
        }

        if ($this->session->get(self::SESSION_REMEMBER_KEY, false) !== true) {
            $this->session->set(self::SESSION_EXPIRES_KEY, time() + $this->session->defaultLifetime());
        }

        $this->cachedUser = $user;

        return $user;
    }

    /**
     * @return array{user: ?User, errorKey: ?string}
     */
    public function attemptLogin(string $email, string $password, bool $remember = false): array
    {
        $normalizedEmail = mb_strtolower(trim($email));
        if ($normalizedEmail === '' || $password === '') {
            return ['user' => null, 'errorKey' => 'auth.error_credentials_required'];
        }

        $user = $this->users->findByEmail($normalizedEmail);
        $hashToCheck = $user !== null ? $user->passwordHash : self::DUMMY_HASH;
        $passwordValid = password_verify($password, $hashToCheck);

        if ($user === null || !$passwordValid) {
            return ['user' => null, 'errorKey' => 'auth.invalid_credentials'];
        }

        if (!$user->isActive) {
            return ['user' => null, 'errorKey' => 'auth.account_inactive'];
        }

        if (password_needs_rehash($user->passwordHash, PASSWORD_DEFAULT)) {
            $upgradedHash = password_hash($password, PASSWORD_DEFAULT);
            $this->users->updatePasswordHash($user->id, $upgradedHash);
            $user = $this->users->findById($user->id) ?? $user;
        }

        $this->establishSession($user, $remember);

        return ['user' => $user, 'errorKey' => null];
    }

    public function logout(): void
    {
        $this->clearAuthSession();
        $this->session->regenerate(true, 0);
        $this->csrf->rotate();
        $this->cachedUser = null;
        $this->userLoaded = true;
    }

    public function isRegistrationEnabled(): bool
    {
        return $this->settings->getBool('registration_enabled', true);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{user: ?User, errors: array<string, string>}
     */
    public function registerReader(array $input): array
    {
        if (!$this->isRegistrationEnabled()) {
            return ['user' => null, 'errors' => ['form' => 'auth.registration_disabled']];
        }

        $rawName = $input['name'] ?? '';
        $rawEmail = $input['email'] ?? '';
        $rawPassword = $input['password'] ?? '';
        $rawConfirm = $input['password_confirmation'] ?? '';

        $name = is_string($rawName) ? trim($rawName) : '';
        $email = is_string($rawEmail) ? mb_strtolower(trim($rawEmail)) : '';
        $password = is_string($rawPassword) ? $rawPassword : '';
        $passwordConfirm = is_string($rawConfirm) ? $rawConfirm : '';

        $errors = [];

        $nameLength = mb_strlen($name);
        if ($nameLength < 2 || $nameLength > 120) {
            $errors['name'] = 'auth.error_name_required';
        }

        if ($email === '' || mb_strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'auth.error_email_invalid';
        } elseif ($this->users->findByEmail($email) !== null) {
            $errors['email'] = 'auth.error_email_taken';
        }

        $passwordLength = strlen($password);
        if ($passwordLength < 8 || $passwordLength > 255) {
            $errors['password'] = 'auth.error_password_length';
        }

        if ($passwordConfirm !== $password) {
            $errors['password_confirmation'] = 'auth.error_password_mismatch';
        }

        if ($errors !== []) {
            return ['user' => null, 'errors' => $errors];
        }

        $readerRole = $this->roles->findBySlug('reader');
        if ($readerRole === null) {
            throw new RuntimeException('Default reader role was not found.');
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $user = $this->users->create(
            roleId: $readerRole->id,
            name: $name,
            email: $email,
            passwordHash: $passwordHash,
            isActive: true,
        );

        $this->establishSession($user, false);

        return ['user' => $user, 'errors' => []];
    }

    private function establishSession(User $user, bool $remember): void
    {
        $sessionLifetime = $remember ? self::REMEMBER_LIFETIME : $this->session->defaultLifetime();
        $cookieLifetime = $remember ? self::REMEMBER_LIFETIME : 0;

        $this->session->regenerate(true, $cookieLifetime);
        $this->csrf->rotate();
        $this->session->set(self::SESSION_USER_KEY, $user->id);
        $this->session->set(self::SESSION_REMEMBER_KEY, $remember);
        $this->session->set(self::SESSION_EXPIRES_KEY, time() + $sessionLifetime);
        $this->cachedUser = $user;
        $this->userLoaded = true;
    }

    private function clearAuthSession(): void
    {
        $this->session->remove(self::SESSION_USER_KEY);
        $this->session->remove(self::SESSION_REMEMBER_KEY);
        $this->session->remove(self::SESSION_EXPIRES_KEY);
    }
}
