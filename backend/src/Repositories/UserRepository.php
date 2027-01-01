<?php

declare(strict_types=1);

namespace App\Repositories;

use Closure;
use PDO;

final class UserRepository
{
    /** @param Closure(): PDO $pdoFactory */
    public function __construct(private readonly Closure $pdoFactory)
    {
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT id, name, username, email, password_hash, is_super_admin, status, last_login_at, created_at
             FROM users
             WHERE email = :email AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function findActiveById(int $id): ?array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT u.id, u.name, u.username, u.email, u.is_super_admin, u.status, u.last_login_at, u.created_at,
                    p.avatar_url, p.headline, p.bio, p.location, p.website_url, p.x_handle, p.github_handle, p.linkedin_url
             FROM users u
             LEFT JOIN user_profiles p ON p.user_id = u.id
             WHERE u.id = :id AND u.status = "active" AND u.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function usernameExists(string $username): bool
    {
        $stmt = ($this->pdoFactory)()->prepare('SELECT 1 FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): int
    {
        $pdo = ($this->pdoFactory)();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, username, email, password_hash, is_super_admin, status)
                 VALUES (:name, :username, :email, :password_hash, 0, "active")'
            );
            $stmt->execute([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password_hash' => $data['password_hash'],
            ]);
            $userId = (int) $pdo->lastInsertId();

            $pdo->prepare('INSERT INTO user_profiles (user_id) VALUES (:user_id)')
                ->execute(['user_id' => $userId]);

            $pdo->commit();
            return $userId;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updateProfile(int $userId, array $data): void
    {
        $pdo = ($this->pdoFactory)();
        if (isset($data['name'])) {
            $pdo->prepare('UPDATE users SET name = :name WHERE id = :id AND deleted_at IS NULL')
                ->execute(['name' => $data['name'], 'id' => $userId]);
        }

        $pdo->prepare(
            'INSERT INTO user_profiles (user_id, avatar_url, headline, bio, location, website_url, x_handle, github_handle, linkedin_url)
             VALUES (:user_id, :avatar_url, :headline, :bio, :location, :website_url, :x_handle, :github_handle, :linkedin_url)
             ON DUPLICATE KEY UPDATE
                avatar_url = VALUES(avatar_url),
                headline = VALUES(headline),
                bio = VALUES(bio),
                location = VALUES(location),
                website_url = VALUES(website_url),
                x_handle = VALUES(x_handle),
                github_handle = VALUES(github_handle),
                linkedin_url = VALUES(linkedin_url)'
        )->execute([
            'user_id' => $userId,
            'avatar_url' => $data['avatar_url'] ?? null,
            'headline' => $data['headline'] ?? null,
            'bio' => $data['bio'] ?? null,
            'location' => $data['location'] ?? null,
            'website_url' => $data['website_url'] ?? null,
            'x_handle' => $data['x_handle'] ?? null,
            'github_handle' => $data['github_handle'] ?? null,
            'linkedin_url' => $data['linkedin_url'] ?? null,
        ]);
    }

    public function updateLastLogin(int $userId): void
    {
        ($this->pdoFactory)()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')
            ->execute(['id' => $userId]);
    }

    public function updatePasswordHash(int $userId, string $hash): void
    {
        ($this->pdoFactory)()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
            ->execute(['hash' => $hash, 'id' => $userId]);
    }

    public function countRecentFailedAttempts(string $email, string $ip, int $windowMinutes): int
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE (email = :email OR ip_address = :ip)
               AND succeeded = 0
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL :minutes MINUTE)'
        );
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':ip', $ip);
        $stmt->bindValue(':minutes', $windowMinutes, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function recordLoginAttempt(string $email, string $ip, bool $succeeded): void
    {
        ($this->pdoFactory)()->prepare(
            'INSERT INTO login_attempts (email, ip_address, succeeded) VALUES (:email, :ip, :succeeded)'
        )->execute([
            'email' => $email,
            'ip' => $ip,
            'succeeded' => $succeeded ? 1 : 0,
        ]);
    }

    public function findMakerByUsername(string $username): ?array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT u.id, u.name, u.username, u.created_at,
                    p.avatar_url, p.headline, p.bio, p.location, p.website_url, p.x_handle, p.github_handle,
                    m.tagline AS maker_tagline, m.specialty, m.portfolio_url, m.is_verified, m.products_launched_count, m.followers_count
             FROM users u
             LEFT JOIN user_profiles p ON p.user_id = u.id
             LEFT JOIN maker_profiles m ON m.user_id = u.id AND m.deleted_at IS NULL
             WHERE u.username = :username AND u.status = "active" AND u.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function listBookmarks(int $userId, int $limit, int $offset): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT id, entity_type, entity_id, created_at
             FROM bookmarks
             WHERE user_id = :user_id
             ORDER BY created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function toggleBookmark(int $userId, string $entityType, int $entityId): bool
    {
        $pdo = ($this->pdoFactory)();
        $check = $pdo->prepare(
            'SELECT id FROM bookmarks WHERE user_id = :uid AND entity_type = :type AND entity_id = :eid LIMIT 1'
        );
        $check->execute(['uid' => $userId, 'type' => $entityType, 'eid' => $entityId]);
        $existingId = $check->fetchColumn();

        if ($existingId !== false) {
            $pdo->prepare('DELETE FROM bookmarks WHERE id = :id')->execute(['id' => $existingId]);
            return false;
        }

        $pdo->prepare(
            'INSERT INTO bookmarks (user_id, entity_type, entity_id) VALUES (:uid, :type, :eid)'
        )->execute(['uid' => $userId, 'type' => $entityType, 'eid' => $entityId]);

        return true;
    }

    public function listNotifications(int $userId, int $limit = 30): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT id, organization_id, type, title, message, action_url, read_at, created_at
             FROM notifications
             WHERE user_id = :user_id
             ORDER BY created_at DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function markNotificationRead(int $userId, int $notificationId): bool
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'UPDATE notifications SET read_at = NOW() WHERE id = :id AND user_id = :user_id AND read_at IS NULL'
        );
        $stmt->execute(['id' => $notificationId, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }
}
