<?php

declare(strict_types=1);

namespace App\Repositories;

use Closure;
use PDO;

final class OrganizationRepository
{
    /** @param Closure(): PDO $pdoFactory */
    public function __construct(private readonly Closure $pdoFactory)
    {
    }

    public function findFirstActiveOrgForUser(int $userId): ?array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT o.id, o.name, o.slug, o.logo_url
             FROM organizations o
             INNER JOIN organization_members om ON om.organization_id = o.id
             WHERE om.user_id = :user_id
               AND om.status = "active" AND om.deleted_at IS NULL
               AND o.status = "active" AND o.deleted_at IS NULL
             ORDER BY om.id ASC
             LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function listForUser(int $userId): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT o.id, o.name, o.slug, o.description, o.logo_url, o.website_url, o.status, o.created_at,
                    om.id AS member_id, om.status AS membership_status,
                    GROUP_CONCAT(DISTINCT r.slug ORDER BY r.slug) AS role_slugs
             FROM organizations o
             INNER JOIN organization_members om ON om.organization_id = o.id
             LEFT JOIN organization_member_roles omr ON omr.organization_member_id = om.id
             LEFT JOIN roles r ON r.id = omr.role_id AND r.scope = "tenant"
             WHERE om.user_id = :user_id
               AND om.status = "active" AND om.deleted_at IS NULL
               AND o.deleted_at IS NULL
             GROUP BY o.id, om.id
             ORDER BY o.name ASC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function findById(int $orgId): ?array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT id, name, slug, description, logo_url, website_url, owner_user_id, status, created_at, updated_at
             FROM organizations
             WHERE id = :id AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['id' => $orgId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function findActiveMembership(int $orgId, int $userId): ?array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT om.id, om.organization_id, om.user_id, om.status
             FROM organization_members om
             INNER JOIN organizations o ON o.id = om.organization_id
             WHERE om.organization_id = :org_id
               AND om.user_id = :user_id
               AND om.status = "active" AND om.deleted_at IS NULL
               AND o.status = "active" AND o.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['org_id' => $orgId, 'user_id' => $userId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return string[] */
    public function getMemberRoles(int $orgMemberId): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT r.slug
             FROM organization_member_roles omr
             INNER JOIN roles r ON r.id = omr.role_id
             WHERE omr.organization_member_id = :member_id AND r.scope = "tenant"'
        );
        $stmt->execute(['member_id' => $orgMemberId]);
        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** @return string[] */
    public function getMemberPermissions(int $orgMemberId): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT DISTINCT p.slug
             FROM organization_member_roles omr
             INNER JOIN roles r ON r.id = omr.role_id AND r.scope = "tenant"
             INNER JOIN role_permissions rp ON rp.role_id = r.id
             INNER JOIN permissions p ON p.id = rp.permission_id AND p.scope = "tenant"
             WHERE omr.organization_member_id = :member_id'
        );
        $stmt->execute(['member_id' => $orgMemberId]);
        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function createWithOwner(int $ownerUserId, array $data): int
    {
        $pdo = ($this->pdoFactory)();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO organizations (name, slug, description, website_url, owner_user_id, status)
                 VALUES (:name, :slug, :description, :website_url, :owner_user_id, "active")'
            );
            $stmt->execute([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'website_url' => $data['website_url'] ?? null,
                'owner_user_id' => $ownerUserId,
            ]);
            $orgId = (int) $pdo->lastInsertId();

            $memberStmt = $pdo->prepare(
                'INSERT INTO organization_members (organization_id, user_id, status, joined_at)
                 VALUES (:org_id, :user_id, "active", NOW())'
            );
            $memberStmt->execute(['org_id' => $orgId, 'user_id' => $ownerUserId]);
            $memberId = (int) $pdo->lastInsertId();

            $roleStmt = $pdo->prepare('SELECT id FROM roles WHERE slug = "tenant_owner" AND scope = "tenant" LIMIT 1');
            $roleStmt->execute();
            $roleId = $roleStmt->fetchColumn();

            if ($roleId !== false) {
                $pdo->prepare(
                    'INSERT INTO organization_member_roles (organization_member_id, role_id) VALUES (:mid, :rid)'
                )->execute(['mid' => $memberId, 'rid' => (int) $roleId]);
            }

            // Assign Starter Free plan by default if present
            $planStmt = $pdo->query('SELECT id FROM subscription_plans WHERE slug = "free" LIMIT 1');
            $freePlanId = $planStmt->fetchColumn();
            if ($freePlanId !== false) {
                $pdo->prepare(
                    'INSERT INTO subscriptions (organization_id, plan_id, billing_cycle, status, current_period_start)
                     VALUES (:org_id, :plan_id, "monthly", "active", NOW())'
                )->execute(['org_id' => $orgId, 'plan_id' => (int) $freePlanId]);
            }

            $pdo->commit();
            return $orgId;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $orgId, array $data): bool
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'UPDATE organizations
             SET name = :name, description = :description, website_url = :website_url, logo_url = :logo_url
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute([
            'id' => $orgId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'website_url' => $data['website_url'] ?? null,
            'logo_url' => $data['logo_url'] ?? null,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function softDelete(int $orgId): bool
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'UPDATE organizations SET deleted_at = NOW(), status = "suspended" WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $orgId]);
        return $stmt->rowCount() > 0;
    }

    public function listMembers(int $orgId): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT om.id AS member_id, om.user_id, om.status, om.joined_at,
                    u.name, u.username, u.email,
                    GROUP_CONCAT(DISTINCT r.slug ORDER BY r.slug) AS role_slugs
             FROM organization_members om
             INNER JOIN users u ON u.id = om.user_id
             LEFT JOIN organization_member_roles omr ON omr.organization_member_id = om.id
             LEFT JOIN roles r ON r.id = omr.role_id AND r.scope = "tenant"
             WHERE om.organization_id = :org_id AND om.deleted_at IS NULL
             GROUP BY om.id
             ORDER BY om.joined_at ASC'
        );
        $stmt->execute(['org_id' => $orgId]);
        return $stmt->fetchAll();
    }

    public function listTenantRoles(): array
    {
        $stmt = ($this->pdoFactory)()->query(
            'SELECT id, slug, name, description FROM roles WHERE scope = "tenant" ORDER BY id ASC'
        );
        return $stmt->fetchAll();
    }

    public function findTenantRoleIdBySlug(string $slug): ?int
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT id FROM roles WHERE slug = :slug AND scope = "tenant" LIMIT 1'
        );
        $stmt->execute(['slug' => $slug]);
        $val = $stmt->fetchColumn();
        return $val === false ? null : (int) $val;
    }

    public function addMember(int $orgId, int $userId, int $roleId, int $invitedByUserId): int
    {
        $pdo = ($this->pdoFactory)();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO organization_members (organization_id, user_id, status, invited_by_user_id, joined_at)
                 VALUES (:org_id, :user_id, "active", :invited_by, NOW())
                 ON DUPLICATE KEY UPDATE status = "active", deleted_at = NULL'
            );
            $stmt->execute([
                'org_id' => $orgId,
                'user_id' => $userId,
                'invited_by' => $invitedByUserId,
            ]);

            $memberIdStmt = $pdo->prepare(
                'SELECT id FROM organization_members WHERE organization_id = :org_id AND user_id = :user_id LIMIT 1'
            );
            $memberIdStmt->execute(['org_id' => $orgId, 'user_id' => $userId]);
            $memberId = (int) $memberIdStmt->fetchColumn();

            $pdo->prepare('DELETE FROM organization_member_roles WHERE organization_member_id = :mid')
                ->execute(['mid' => $memberId]);
            $pdo->prepare('INSERT INTO organization_member_roles (organization_member_id, role_id) VALUES (:mid, :rid)')
                ->execute(['mid' => $memberId, 'rid' => $roleId]);

            $pdo->commit();
            return $memberId;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updateMemberRole(int $orgId, int $memberId, int $roleId): bool
    {
        $pdo = ($this->pdoFactory)();
        $check = $pdo->prepare(
            'SELECT id FROM organization_members WHERE id = :mid AND organization_id = :org_id AND deleted_at IS NULL LIMIT 1'
        );
        $check->execute(['mid' => $memberId, 'org_id' => $orgId]);
        if ($check->fetchColumn() === false) {
            return false;
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM organization_member_roles WHERE organization_member_id = :mid')
                ->execute(['mid' => $memberId]);
            $pdo->prepare('INSERT INTO organization_member_roles (organization_member_id, role_id) VALUES (:mid, :rid)')
                ->execute(['mid' => $memberId, 'rid' => $roleId]);
            $pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function removeMember(int $orgId, int $memberId): bool
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'UPDATE organization_members SET deleted_at = NOW(), status = "suspended"
             WHERE id = :mid AND organization_id = :org_id AND deleted_at IS NULL'
        );
        $stmt->execute(['mid' => $memberId, 'org_id' => $orgId]);
        return $stmt->rowCount() > 0;
    }
}
