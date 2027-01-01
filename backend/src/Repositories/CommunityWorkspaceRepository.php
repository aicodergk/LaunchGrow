<?php

declare(strict_types=1);

namespace App\Repositories;

use Closure;
use PDO;

final class CommunityWorkspaceRepository
{
    /** @param Closure(): PDO $pdoFactory */
    public function __construct(private readonly Closure $pdoFactory)
    {
    }

    // ---- Following users ----
    public function toggleFollow(int $followerUserId, int $followedUserId): array
    {
        $pdo = ($this->pdoFactory)();
        $pdo->beginTransaction();

        try {
            $check = $pdo->prepare(
                'SELECT id FROM user_follows WHERE follower_user_id = :follower AND followed_user_id = :followed LIMIT 1'
            );
            $check->execute(['follower' => $followerUserId, 'followed' => $followedUserId]);
            $existingId = $check->fetchColumn();

            if ($existingId !== false) {
                $pdo->prepare('DELETE FROM user_follows WHERE id = :id')->execute(['id' => $existingId]);
                $pdo->prepare(
                    'UPDATE maker_profiles SET followers_count = GREATEST(followers_count - 1, 0) WHERE user_id = :uid'
                )->execute(['uid' => $followedUserId]);
                $following = false;
            } else {
                $pdo->prepare(
                    'INSERT INTO user_follows (follower_user_id, followed_user_id) VALUES (:follower, :followed)'
                )->execute(['follower' => $followerUserId, 'followed' => $followedUserId]);
                $pdo->prepare(
                    'UPDATE maker_profiles SET followers_count = followers_count + 1 WHERE user_id = :uid'
                )->execute(['uid' => $followedUserId]);
                $following = true;
            }

            $countStmt = $pdo->prepare('SELECT COUNT(*) FROM user_follows WHERE followed_user_id = :uid');
            $countStmt->execute(['uid' => $followedUserId]);
            $followersCount = (int) $countStmt->fetchColumn();

            $pdo->commit();
            return ['following' => $following, 'followers_count' => $followersCount];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // ---- Entity Likes ----
    public function toggleLike(int $userId, string $entityType, int $entityId): array
    {
        $pdo = ($this->pdoFactory)();
        $pdo->beginTransaction();

        try {
            $check = $pdo->prepare(
                'SELECT id FROM entity_likes WHERE user_id = :uid AND entity_type = :type AND entity_id = :eid LIMIT 1'
            );
            $check->execute(['uid' => $userId, 'type' => $entityType, 'eid' => $entityId]);
            $existingId = $check->fetchColumn();

            $table = match ($entityType) {
                'discussion' => 'discussions',
                'comment' => 'comments',
                'review' => 'reviews',
                default => 'discussions',
            };
            $col = $entityType === 'review' ? 'helpful_count' : 'likes_count';

            if ($existingId !== false) {
                $pdo->prepare('DELETE FROM entity_likes WHERE id = :id')->execute(['id' => $existingId]);
                $pdo->prepare("UPDATE {$table} SET {$col} = GREATEST({$col} - 1, 0) WHERE id = :eid")
                    ->execute(['eid' => $entityId]);
                $liked = false;
            } else {
                $pdo->prepare(
                    'INSERT INTO entity_likes (user_id, entity_type, entity_id) VALUES (:uid, :type, :eid)'
                )->execute(['uid' => $userId, 'type' => $entityType, 'eid' => $entityId]);
                $pdo->prepare("UPDATE {$table} SET {$col} = {$col} + 1 WHERE id = :eid")
                    ->execute(['eid' => $entityId]);
                $liked = true;
            }

            $cntStmt = $pdo->prepare("SELECT {$col} FROM {$table} WHERE id = :eid");
            $cntStmt->execute(['eid' => $entityId]);
            $likesCount = (int) $cntStmt->fetchColumn();

            $pdo->commit();
            return ['liked' => $liked, 'likes_count' => $likesCount];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    // ---- Product Collections ----
    public function listPublicCollections(int $limit = 20): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT c.id, c.name, c.slug, c.description, c.is_public, c.items_count, c.created_at,
                    u.name AS curator_name, u.username AS curator_username
             FROM collections c
             INNER JOIN users u ON u.id = c.user_id
             WHERE c.is_public = 1 AND c.deleted_at IS NULL
             ORDER BY c.items_count DESC, c.created_at DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function createCollection(int $userId, string $name, string $slug, ?string $description, bool $isPublic): int
    {
        $pdo = ($this->pdoFactory)();
        $stmt = $pdo->prepare(
            'INSERT INTO collections (user_id, name, slug, description, is_public)
             VALUES (:uid, :name, :slug, :description, :is_public)'
        );
        $stmt->execute([
            'uid' => $userId,
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'is_public' => $isPublic ? 1 : 0,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function addItemToCollection(int $collectionId, int $userId, int $productId, ?string $note): bool
    {
        $pdo = ($this->pdoFactory)();
        $owner = $pdo->prepare('SELECT id FROM collections WHERE id = :id AND user_id = :uid AND deleted_at IS NULL LIMIT 1');
        $owner->execute(['id' => $collectionId, 'uid' => $userId]);
        if ($owner->fetchColumn() === false) {
            return false;
        }

        $pdo->prepare(
            'INSERT IGNORE INTO collection_items (collection_id, product_id, note)
             VALUES (:cid, :pid, :note)'
        )->execute(['cid' => $collectionId, 'pid' => $productId, 'note' => $note]);

        $pdo->prepare(
            'UPDATE collections SET items_count = (SELECT COUNT(*) FROM collection_items WHERE collection_id = :cid)
             WHERE id = :cid2'
        )->execute(['cid' => $collectionId, 'cid2' => $collectionId]);

        return true;
    }

    // ---- Content Reporting & Moderation ----
    public function createReport(int $reporterId, string $entityType, int $entityId, string $reason, ?string $details): int
    {
        $pdo = ($this->pdoFactory)();
        $stmt = $pdo->prepare(
            'INSERT INTO content_reports (reporter_user_id, entity_type, entity_id, reason, details, status)
             VALUES (:reporter, :type, :eid, :reason, :details, "open")'
        );
        $stmt->execute([
            'reporter' => $reporterId,
            'type' => $entityType,
            'eid' => $entityId,
            'reason' => $reason,
            'details' => $details,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function listReports(int $limit = 50, int $offset = 0): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT r.*, u.email AS reporter_email
             FROM content_reports r
             INNER JOIN users u ON u.id = r.reporter_user_id
             ORDER BY FIELD(r.status, "open", "reviewing", "resolved", "dismissed"), r.created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function resolveReport(int $reportId, int $adminUserId, string $status, ?string $notes): bool
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'UPDATE content_reports
             SET status = :status, resolved_by_user_id = :admin, resolution_notes = :notes
             WHERE id = :id'
        );
        $stmt->execute([
            'id' => $reportId,
            'status' => $status,
            'admin' => $adminUserId,
            'notes' => $notes,
        ]);
        return $stmt->rowCount() > 0;
    }

    // ---- Organization Invitations ----
    public function createInvitation(int $orgId, string $email, int $roleId, string $tokenHash, int $invitedByUserId): int
    {
        $pdo = ($this->pdoFactory)();
        $stmt = $pdo->prepare(
            'INSERT INTO organization_invitations
                (organization_id, email, role_id, token_hash, invited_by_user_id, status, expires_at)
             VALUES
                (:org_id, :email, :role_id, :token_hash, :invited_by, "pending", DATE_ADD(NOW(), INTERVAL 7 DAY))'
        );
        $stmt->execute([
            'org_id' => $orgId,
            'email' => $email,
            'role_id' => $roleId,
            'token_hash' => $tokenHash,
            'invited_by' => $invitedByUserId,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function listInvitationsForOrg(int $orgId): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT i.id, i.email, i.status, i.expires_at, i.created_at,
                    r.slug AS role_slug, r.name AS role_name,
                    u.name AS invited_by_name
             FROM organization_invitations i
             INNER JOIN roles r ON r.id = i.role_id
             INNER JOIN users u ON u.id = i.invited_by_user_id
             WHERE i.organization_id = :org_id
             ORDER BY i.created_at DESC'
        );
        $stmt->execute(['org_id' => $orgId]);
        return $stmt->fetchAll();
    }

    public function revokeInvitation(int $orgId, int $invitationId): bool
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'UPDATE organization_invitations SET status = "revoked"
             WHERE id = :id AND organization_id = :org_id AND status = "pending"'
        );
        $stmt->execute(['id' => $invitationId, 'org_id' => $orgId]);
        return $stmt->rowCount() > 0;
    }

    // ---- Role Permissions Matrix & Org Activity Logs ----
    public function getTenantRolePermissions(): array
    {
        $stmt = ($this->pdoFactory)()->query(
            'SELECT r.slug AS role_slug, r.name AS role_name, p.slug AS permission_slug, p.module
             FROM roles r
             LEFT JOIN role_permissions rp ON rp.role_id = r.id
             LEFT JOIN permissions p ON p.id = rp.permission_id AND p.scope = "tenant"
             WHERE r.scope = "tenant"
             ORDER BY r.id ASC, p.module ASC, p.slug ASC'
        );
        return $stmt->fetchAll();
    }

    public function listActivityLogsForOrg(int $orgId, int $limit = 40, int $offset = 0): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT a.id, a.action, a.entity_type, a.entity_id, a.ip_address, a.metadata_json, a.created_at,
                    u.name AS actor_name, u.email AS actor_email
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.actor_user_id
             WHERE a.organization_id = :org_id
             ORDER BY a.created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':org_id', $orgId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
