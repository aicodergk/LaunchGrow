<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\OrganizationRepository;
use App\Repositories\UserRepository;
use App\Support\AppException;
use App\Support\AuditLogger;
use App\Support\PasswordHasher;
use App\Support\SessionManager;
use App\Support\Slugger;
use Psr\Http\Message\ServerRequestInterface;

final class AuthService
{
    /** @param array<string, mixed> $authConfig */
    public function __construct(
        private readonly UserRepository $users,
        private readonly OrganizationRepository $organizations,
        private readonly SessionManager $session,
        private readonly AuditLogger $audit,
        private readonly array $authConfig
    ) {
    }

    public function register(array $input, ServerRequestInterface $request): array
    {
        $email = strtolower(trim((string) $input['email']));
        if ($this->users->findByEmail($email) !== null) {
            throw new AppException('An account with this email already exists.', 409);
        }

        $baseUsername = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($input['username'] ?? $input['name'])));
        $username = ($baseUsername !== '' ? mb_substr($baseUsername, 0, 48) : 'maker');
        if ($this->users->usernameExists($username)) {
            $username .= bin2hex(random_bytes(2));
        }

        $userId = $this->users->create([
            'name' => trim((string) $input['name']),
            'username' => $username,
            'email' => $email,
            'password_hash' => PasswordHasher::hash((string) $input['password']),
        ]);

        // Create a default personal workspace so the user can launch immediately
        $orgName = trim((string) ($input['organization_name'] ?? ($input['name'] . "'s Workspace")));
        $orgId = $this->organizations->createWithOwner($userId, [
            'name' => $orgName,
            'slug' => Slugger::make($orgName, true),
            'description' => null,
            'website_url' => null,
        ]);

        $this->session->setAuthenticatedUser($userId, $orgId);
        $this->audit->log('auth.register', $userId, $orgId, 'user', $userId, [], $request);

        return [
            'user' => $this->users->findActiveById($userId),
            'active_organization_id' => $orgId,
            'csrf_token' => $this->session->getCsrfToken(),
        ];
    }

    public function login(string $email, string $password, ServerRequestInterface $request): array
    {
        $normalizedEmail = strtolower(trim($email));
        $ip = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? '0.0.0.0');
        $maxAttempts = (int) ($this->authConfig['max_login_attempts'] ?? 5);
        $windowMinutes = (int) ($this->authConfig['lockout_minutes'] ?? 15);

        $recentFailures = $this->users->countRecentFailedAttempts($normalizedEmail, $ip, $windowMinutes);
        if ($recentFailures >= $maxAttempts) {
            $this->audit->log('auth.login_throttled', null, null, null, null, ['email' => $normalizedEmail], $request);
            throw new AppException(
                "Too many failed login attempts. Please try again in {$windowMinutes} minutes.",
                429
            );
        }

        $user = $this->users->findByEmail($normalizedEmail);
        if ($user === null || $user['status'] !== 'active' || !PasswordHasher::verify($password, $user['password_hash'])) {
            $this->users->recordLoginAttempt($normalizedEmail, $ip, false);
            $this->audit->log('auth.login_failed', null, null, null, null, ['email' => $normalizedEmail], $request);
            throw new AppException('Invalid email or password.', 401);
        }

        $userId = (int) $user['id'];
        $this->users->recordLoginAttempt($normalizedEmail, $ip, true);
        $this->users->updateLastLogin($userId);

        if (PasswordHasher::needsRehash($user['password_hash'])) {
            $this->users->updatePasswordHash($userId, PasswordHasher::hash($password));
        }

        $defaultOrg = $this->organizations->findFirstActiveOrgForUser($userId);
        $defaultOrgId = $defaultOrg !== null ? (int) $defaultOrg['id'] : null;

        $this->session->setAuthenticatedUser($userId, $defaultOrgId);
        $this->audit->log('auth.login_success', $userId, $defaultOrgId, 'user', $userId, [], $request);

        return [
            'user' => $this->users->findActiveById($userId),
            'active_organization_id' => $defaultOrgId,
            'csrf_token' => $this->session->getCsrfToken(),
        ];
    }

    public function logout(?int $userId, ServerRequestInterface $request): void
    {
        if ($userId !== null) {
            $this->audit->log('auth.logout', $userId, $this->session->getActiveOrganizationId(), 'user', $userId, [], $request);
        }
        $this->session->destroy();
    }

    public function me(int $userId): array
    {
        $user = $this->users->findActiveById($userId);
        if ($user === null) {
            throw new AppException('User not found.', 404);
        }

        return [
            'user' => $user,
            'active_organization_id' => $this->session->getActiveOrganizationId(),
            'organizations' => $this->organizations->listForUser($userId),
            'csrf_token' => $this->session->getCsrfToken(),
        ];
    }
}
