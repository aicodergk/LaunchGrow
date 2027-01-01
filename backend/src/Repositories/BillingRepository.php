<?php

declare(strict_types=1);

namespace App\Repositories;

use Closure;
use PDO;

final class BillingRepository
{
    /** @param Closure(): PDO $pdoFactory */
    public function __construct(private readonly Closure $pdoFactory)
    {
    }

    public function listPlans(): array
    {
        $stmt = ($this->pdoFactory)()->query(
            'SELECT id, slug, name, description, price_monthly_cents, price_yearly_cents,
                    currency, max_products, max_team_members, featured_credits_monthly, features_json
             FROM subscription_plans
             WHERE is_active = 1
             ORDER BY sort_order ASC'
        );
        return $stmt->fetchAll();
    }

    public function findPlanBySlug(string $slug): ?array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT * FROM subscription_plans WHERE slug = :slug AND is_active = 1 LIMIT 1'
        );
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function getActiveSubscriptionForOrg(int $orgId): ?array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT s.id, s.organization_id, s.plan_id, s.billing_cycle, s.status,
                    s.current_period_start, s.current_period_end, s.created_at,
                    sp.slug AS plan_slug, sp.name AS plan_name,
                    sp.max_products, sp.max_team_members, sp.featured_credits_monthly
             FROM subscriptions s
             INNER JOIN subscription_plans sp ON sp.id = s.plan_id
             WHERE s.organization_id = :org_id AND s.status IN ("trialing", "active", "past_due")
             ORDER BY s.id DESC
             LIMIT 1'
        );
        $stmt->execute(['org_id' => $orgId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function listPaymentsForOrg(int $orgId, int $limit, int $offset): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT id, subscription_id, amount_cents, currency, status, provider, description, paid_at, created_at
             FROM payments
             WHERE organization_id = :org_id
             ORDER BY created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':org_id', $orgId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function changePlan(int $orgId, int $planId, string $billingCycle): int
    {
        $pdo = ($this->pdoFactory)();
        $pdo->beginTransaction();

        try {
            $pdo->prepare(
                'UPDATE subscriptions SET status = "cancelled", cancelled_at = NOW()
                 WHERE organization_id = :org_id AND status IN ("trialing", "active")'
            )->execute(['org_id' => $orgId]);

            $interval = $billingCycle === 'yearly' ? 'INTERVAL 1 YEAR' : 'INTERVAL 1 MONTH';
            $stmt = $pdo->prepare(
                "INSERT INTO subscriptions
                    (organization_id, plan_id, billing_cycle, status, current_period_start, current_period_end)
                 VALUES
                    (:org_id, :plan_id, :cycle, 'active', NOW(), DATE_ADD(NOW(), {$interval}))"
            );
            $stmt->execute([
                'org_id' => $orgId,
                'plan_id' => $planId,
                'cycle' => $billingCycle,
            ]);
            $subId = (int) $pdo->lastInsertId();

            $pdo->commit();
            return $subId;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
