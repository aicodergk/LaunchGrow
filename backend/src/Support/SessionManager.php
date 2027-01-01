<?php

declare(strict_types=1);

namespace App\Support;

final class SessionManager
{
    private const CSRF_KEY = '_csrf_token';
    private const USER_ID_KEY = '_user_id';
    private const ACTIVE_ORG_KEY = '_active_organization_id';
    private const LAST_REGEN_KEY = '_last_regenerated_at';

    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config)
    {
    }

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        $name = (string) ($this->config['name'] ?? 'launchgrow_session');
        session_name($name);

        session_set_cookie_params([
            'lifetime' => (int) ($this->config['lifetime'] ?? 7200),
            'path' => '/',
            'domain' => (string) ($this->config['domain'] ?? ''),
            'secure' => (bool) ($this->config['secure'] ?? true),
            'httponly' => true,
            'samesite' => (string) ($this->config['samesite'] ?? 'Lax'),
        ]);

        session_start();

        // Periodically regenerate session ID to limit session fixation window
        $now = time();
        $lastRegen = (int) ($_SESSION[self::LAST_REGEN_KEY] ?? 0);
        if ($lastRegen === 0) {
            $_SESSION[self::LAST_REGEN_KEY] = $now;
        } elseif (($now - $lastRegen) > 1800) {
            $this->regenerate();
        }
    }

    public function regenerate(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        session_regenerate_id(true);
        $_SESSION[self::LAST_REGEN_KEY] = time();
    }

    public function getCsrfToken(): string
    {
        if (empty($_SESSION[self::CSRF_KEY]) || !is_string($_SESSION[self::CSRF_KEY])) {
            $_SESSION[self::CSRF_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::CSRF_KEY];
    }

    public function rotateCsrfToken(): string
    {
        $_SESSION[self::CSRF_KEY] = bin2hex(random_bytes(32));
        return $_SESSION[self::CSRF_KEY];
    }

    public function verifyCsrfToken(?string $token): bool
    {
        $stored = $_SESSION[self::CSRF_KEY] ?? null;
        if (!is_string($stored) || !is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($stored, $token);
    }

    public function setAuthenticatedUser(int $userId, ?int $defaultOrganizationId = null): void
    {
        $this->regenerate();
        $_SESSION[self::USER_ID_KEY] = $userId;
        if ($defaultOrganizationId !== null) {
            $_SESSION[self::ACTIVE_ORG_KEY] = $defaultOrganizationId;
        } else {
            unset($_SESSION[self::ACTIVE_ORG_KEY]);
        }
        $this->rotateCsrfToken();
    }

    public function getUserId(): ?int
    {
        $id = $_SESSION[self::USER_ID_KEY] ?? null;
        return is_int($id) ? $id : (is_numeric($id) ? (int) $id : null);
    }

    public function setActiveOrganizationId(int $organizationId): void
    {
        $_SESSION[self::ACTIVE_ORG_KEY] = $organizationId;
    }

    public function getActiveOrganizationId(): ?int
    {
        $id = $_SESSION[self::ACTIVE_ORG_KEY] ?? null;
        return is_int($id) ? $id : (is_numeric($id) ? (int) $id : null);
    }

    public function clearActiveOrganization(): void
    {
        unset($_SESSION[self::ACTIVE_ORG_KEY]);
    }

    public function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]
            );
        }

        session_destroy();
    }
}
