<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\AppException;
use Closure;
use PDO;

/**
 * Enforces subscription plan quotas (max_products, max_team_members) strictly
 * on the PHP backend using live MySQL counts.
 */
final class PlanQuotaService
{
    /** @param Closure(): PDO $pdoFactory */
    public function __construct(private readonly Closure $pdoFactory)
    {
    }

    /** @return array{max_products: int, max_team_members: int, plan_name: string} */
    private function getActivePlanLimits(int $orgId): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT sp.name AS plan_name, sp.max_products, sp.max_team_members
             FROM subscriptions s
             INNER JOIN subscription_plans sp ON sp.id = s.plan_id
             WHERE s.organization_id = :org_id AND s.status IN ("trialing", "active")
             ORDER BY s.id DESC
             LIMIT 1'
        );
        $stmt->execute(['org_id' => $orgId]);
        $row = $stmt->fetch();

        if ($row !== false) {
            return [
                'plan_name' => (string) $row['plan_name'],
                'max_products' => (int) $row['max_products'],
                'max_team_members' => (int) $row['max_team_members'],
            ];
        }

        // Default conservative Free tier limits if no subscription row exists
        return [
            'plan_name' => 'Free',
            'max_products' => 2,
            'max_team_members' => 2,
        ];
    }

    public function assertCanCreateProduct(int $orgId): void
    {
        $limits = $this->getActivePlanLimits($orgId);
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT COUNT(*) FROM products WHERE organization_id = :org_id AND deleted_at IS NULL'
        );
        $stmt->execute(['org_id' => $orgId]);
        $current = (int) $stmt->fetchColumn();

        if ($current >= $limits['max_products']) {
            throw new AppException(
                sprintf(
                    'Plan limit reached: your %s plan allows up to %d products. Please upgrade to add more.',
                    $limits['plan_name'],
                    $limits['max_products']
                ),
                403
            );
        }
    }

    public function assertCanAddMember(int $orgId): void
    {
        $limits = $this->getActivePlanLimits($orgId);
        $pdo = ($this->pdoFactory)();

        $membersStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM organization_members
             WHERE organization_id = :org_id AND status IN ("active", "invited") AND deleted_at IS NULL'
        );
        $membersStmt->execute(['org_id' => $orgId]);
        $membersCount = (int) $membersStmt->fetchColumn();

        $pendingInvStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM organization_invitations
             WHERE organization_id = :org_id AND status = "pending" AND expires_at > NOW()'
        );
        $pendingInvStmt->execute(['org_id' => $orgId]);
        $pendingInvCount = (int) $pendingInvStmt->fetchColumn();

        if (($membersCount + $pendingInvCount) >= $limits['max_team_members']) {
            throw new AppException(
                sprintf(
                    'Plan limit reached: your %s plan allows up to %d team members (including pending invites). Please upgrade to invite more.',
                    $limits['plan_name'],
                    $limits['max_team_members']
                ),
                403
            );
        }
    }
}
