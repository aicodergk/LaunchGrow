<?php

declare(strict_types=1);

namespace App\Repositories;

use Closure;
use PDO;

final class AdminRepository
{
    /** @param Closure(): PDO $pdoFactory */
    public function __construct(private readonly Closure $pdoFactory)
    {
    }

    public function overviewMetrics(): array
    {
        $pdo = ($this->pdoFactory)();

        $grossRevenueCents = (int) $pdo->query(
            'SELECT COALESCE(SUM(amount_cents), 0) FROM payments WHERE status = "succeeded"'
        )->fetchColumn();

        $refundedCents = (int) $pdo->query(
            'SELECT COALESCE(SUM(amount_cents), 0) FROM refunds WHERE status = "processed"'
        )->fetchColumn();

        $mrrCents = (int) $pdo->query(
            'SELECT COALESCE(SUM(
                CASE WHEN s.billing_cycle = "yearly"
                     THEN ROUND(sp.price_yearly_cents / 12)
                     ELSE sp.price_monthly_cents
                END
             ), 0)
             FROM subscriptions s
             INNER JOIN subscription_plans sp ON sp.id = s.plan_id
             WHERE s.status = "active"'
        )->fetchColumn();

        return [
            'users_count' => (int) $pdo->query('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL')->fetchColumn(),
            'organizations_count' => (int) $pdo->query('SELECT COUNT(*) FROM organizations WHERE deleted_at IS NULL')->fetchColumn(),
            'products_count' => (int) $pdo->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL')->fetchColumn(),
            'launches_count' => (int) $pdo->query('SELECT COUNT(*) FROM product_launches WHERE deleted_at IS NULL')->fetchColumn(),
            'pending_launches_count' => (int) $pdo->query('SELECT COUNT(*) FROM product_launches WHERE status = "pending_review" AND deleted_at IS NULL')->fetchColumn(),
            'votes_count' => (int) $pdo->query('SELECT COUNT(*) FROM launch_votes')->fetchColumn(),
            'reviews_count' => (int) $pdo->query('SELECT COUNT(*) FROM reviews WHERE deleted_at IS NULL')->fetchColumn(),
            'active_subscriptions_count' => (int) $pdo->query('SELECT COUNT(*) FROM subscriptions WHERE status = "active"')->fetchColumn(),
            'payments_count' => (int) $pdo->query('SELECT COUNT(*) FROM payments')->fetchColumn(),
            'gross_revenue_cents' => $grossRevenueCents,
            'refunded_cents' => $refundedCents,
            'net_revenue_cents' => max(0, $grossRevenueCents - $refundedCents),
            'mrr_cents' => $mrrCents,
            'categories_count' => (int) $pdo->query('SELECT COUNT(*) FROM product_categories WHERE deleted_at IS NULL')->fetchColumn(),
            'active_deals_count' => (int) $pdo->query('SELECT COUNT(*) FROM deals WHERE status = "active" AND deleted_at IS NULL')->fetchColumn(),
            'discussions_count' => (int) $pdo->query('SELECT COUNT(*) FROM discussions WHERE deleted_at IS NULL')->fetchColumn(),
            'open_reports_count' => (int) $pdo->query('SELECT COUNT(*) FROM content_reports WHERE status = "open"')->fetchColumn(),
        ];
    }

    public function listUsers(int $limit, int $offset): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT id, name, username, email, is_super_admin, status, last_login_at, created_at
             FROM users
             WHERE deleted_at IS NULL
             ORDER BY created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function listOrganizations(int $limit, int $offset): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT o.id, o.name, o.slug, o.status, o.created_at, u.email AS owner_email,
                    (SELECT COUNT(*) FROM organization_members om WHERE om.organization_id = o.id AND om.deleted_at IS NULL) AS members_count,
                    (SELECT COUNT(*) FROM products p WHERE p.organization_id = o.id AND p.deleted_at IS NULL) AS products_count
             FROM organizations o
             INNER JOIN users u ON u.id = o.owner_user_id
             WHERE o.deleted_at IS NULL
             ORDER BY o.created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function moderateLaunch(int $launchId, string $status, ?string $notes): bool
    {
        $pdo = ($this->pdoFactory)();
        $launchedAtSql = $status === 'live' ? ', launched_at = COALESCE(launched_at, NOW())' : '';
        $stmt = $pdo->prepare(
            "UPDATE product_launches
             SET status = :status, moderation_notes = :notes {$launchedAtSql}
             WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['id' => $launchId, 'status' => $status, 'notes' => $notes]);

        if ($status === 'live' && $stmt->rowCount() > 0) {
            $pdo->prepare(
                'UPDATE products p
                 INNER JOIN product_launches l ON l.product_id = p.id
                 SET p.status = "published"
                 WHERE l.id = :lid'
            )->execute(['lid' => $launchId]);
        }

        return $stmt->rowCount() > 0;
    }

    public function listAuditLogs(int $limit, int $offset): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT a.id, a.actor_user_id, a.organization_id, a.action, a.entity_type, a.entity_id,
                    a.ip_address, a.metadata_json, a.created_at,
                    u.email AS actor_email
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.actor_user_id
             ORDER BY a.created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function listSettings(): array
    {
        return ($this->pdoFactory)()->query(
            'SELECT setting_key, setting_value, value_type, description, updated_at
             FROM platform_settings
             ORDER BY setting_key ASC'
        )->fetchAll();
    }

    public function updateSetting(string $key, string $value, int $updatedByUserId): bool
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'UPDATE platform_settings
             SET setting_value = :value, updated_by_user_id = :uid
             WHERE setting_key = :key'
        );
        $stmt->execute(['key' => $key, 'value' => $value, 'uid' => $updatedByUserId]);
        return $stmt->rowCount() > 0;
    }
}
