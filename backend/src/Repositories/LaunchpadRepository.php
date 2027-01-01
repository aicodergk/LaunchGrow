<?php

declare(strict_types=1);

namespace App\Repositories;

use Closure;
use PDO;

final class LaunchpadRepository
{
    /** @param Closure(): PDO $pdoFactory */
    public function __construct(private readonly Closure $pdoFactory)
    {
    }

    // ---- Tags ----
    public function listTags(): array
    {
        return ($this->pdoFactory)()->query(
            'SELECT t.id, t.name, t.slug, COUNT(pt.product_id) AS usage_count
             FROM tags t
             LEFT JOIN product_tags pt ON pt.tag_id = t.id
             GROUP BY t.id
             ORDER BY t.name ASC'
        )->fetchAll();
    }

    /** @param int[] $tagIds */
    public function syncProductTags(int $productId, array $tagIds): void
    {
        $pdo = ($this->pdoFactory)();
        $pdo->prepare('DELETE FROM product_tags WHERE product_id = :pid')->execute(['pid' => $productId]);

        $insert = $pdo->prepare('INSERT IGNORE INTO product_tags (product_id, tag_id) VALUES (:pid, :tid)');
        foreach ($tagIds as $tagId) {
            $insert->execute(['pid' => $productId, 'tid' => (int) $tagId]);
        }
    }

    public function getTagsForProduct(int $productId): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT t.id, t.name, t.slug
             FROM tags t
             INNER JOIN product_tags pt ON pt.tag_id = t.id
             WHERE pt.product_id = :pid
             ORDER BY t.name ASC'
        );
        $stmt->execute(['pid' => $productId]);
        return $stmt->fetchAll();
    }

    // ---- Media / Gallery ----
    public function listMediaForProduct(int $productId): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT id, media_type, url, alt_text, sort_order, created_at
             FROM product_media
             WHERE product_id = :pid
             ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute(['pid' => $productId]);
        return $stmt->fetchAll();
    }

    public function addMedia(int $productId, int $orgId, string $mediaType, string $url, ?string $altText, int $sortOrder): int
    {
        $pdo = ($this->pdoFactory)();
        $stmt = $pdo->prepare(
            'INSERT INTO product_media (product_id, organization_id, media_type, url, alt_text, sort_order)
             VALUES (:pid, :org_id, :media_type, :url, :alt_text, :sort_order)'
        );
        $stmt->execute([
            'pid' => $productId,
            'org_id' => $orgId,
            'media_type' => $mediaType,
            'url' => $url,
            'alt_text' => $altText,
            'sort_order' => $sortOrder,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function deleteMediaForOrg(int $mediaId, int $orgId): bool
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'DELETE FROM product_media WHERE id = :id AND organization_id = :org_id'
        );
        $stmt->execute(['id' => $mediaId, 'org_id' => $orgId]);
        return $stmt->rowCount() > 0;
    }

    // ---- Comparisons ----
    /** @param string[] $slugs */
    public function compareBySlugs(array $slugs): array
    {
        if ($slugs === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($slugs), '?'));
        $pdo = ($this->pdoFactory)();
        $stmt = $pdo->prepare(
            "SELECT p.id, p.name, p.slug, p.tagline, p.website_url, p.logo_url,
                    p.pricing_model, p.starting_price_cents, p.upvotes_count,
                    p.reviews_count, p.average_rating, p.comments_count,
                    c.name AS category_name, c.slug AS category_slug
             FROM products p
             INNER JOIN product_categories c ON c.id = p.category_id
             WHERE p.slug IN ({$placeholders}) AND p.status = 'published' AND p.deleted_at IS NULL"
        );
        $stmt->execute(array_values($slugs));
        $products = $stmt->fetchAll();

        foreach ($products as &$product) {
            $featStmt = $pdo->prepare('SELECT title, description FROM product_features WHERE product_id = ? ORDER BY sort_order ASC');
            $featStmt->execute([$product['id']]);
            $product['features'] = $featStmt->fetchAll();
            $product['tags'] = $this->getTagsForProduct((int) $product['id']);
        }

        return $products;
    }

    // ---- Alternatives ----
    public function listAlternativesDirectory(int $limit = 30): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT p.id, p.name, p.slug, p.tagline, c.name AS category_name,
                    COUNT(pa.alternative_product_id) AS alternatives_count
             FROM products p
             INNER JOIN product_categories c ON c.id = p.category_id
             INNER JOIN product_alternatives pa ON pa.product_id = p.id
             WHERE p.deleted_at IS NULL
             GROUP BY p.id
             ORDER BY alternatives_count DESC, p.upvotes_count DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listAlternativesForProductSlug(string $slug): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT alt.id, alt.name, alt.slug, alt.tagline, alt.logo_url, alt.pricing_model,
                    alt.upvotes_count, alt.average_rating, alt.reviews_count,
                    c.name AS category_name, pa.reason, pa.upvotes_count AS match_votes
             FROM products src
             INNER JOIN product_alternatives pa ON pa.product_id = src.id
             INNER JOIN products alt ON alt.id = pa.alternative_product_id
             INNER JOIN product_categories c ON c.id = alt.category_id
             WHERE src.slug = :slug AND alt.deleted_at IS NULL AND alt.status = "published"
             ORDER BY pa.upvotes_count DESC, alt.upvotes_count DESC'
        );
        $stmt->execute(['slug' => $slug]);
        return $stmt->fetchAll();
    }

    public function linkAlternative(int $productId, int $alternativeProductId, ?string $reason): int
    {
        $pdo = ($this->pdoFactory)();
        $stmt = $pdo->prepare(
            'INSERT INTO product_alternatives (product_id, alternative_product_id, reason)
             VALUES (:pid, :alt_id, :reason)
             ON DUPLICATE KEY UPDATE reason = VALUES(reason)'
        );
        $stmt->execute([
            'pid' => $productId,
            'alt_id' => $alternativeProductId,
            'reason' => $reason,
        ]);

        return (int) $pdo->lastInsertId();
    }

    // ---- Voting restriction helper ----
    public function isUserMemberOfOrg(int $orgId, int $userId): bool
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT 1 FROM organization_members
             WHERE organization_id = :org_id AND user_id = :uid AND status = "active" AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['org_id' => $orgId, 'uid' => $userId]);
        return $stmt->fetchColumn() !== false;
    }

    public function countRelaunchesForProduct(int $productId): int
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT COUNT(*) FROM product_launches WHERE product_id = :pid AND launch_option = "relaunch" AND deleted_at IS NULL'
        );
        $stmt->execute(['pid' => $productId]);
        return (int) $stmt->fetchColumn();
    }

    public function createLaunchWithOption(int $orgId, int $userId, array $data): int
    {
        $option = (string) ($data['launch_option'] ?? 'free_waitlist');
        $priority = match ($option) {
            'skip_the_line' => 100,
            'fast_track' => 50,
            'relaunch' => 25,
            default => 0,
        };
        $relaunchNum = $option === 'relaunch'
            ? $this->countRelaunchesForProduct((int) $data['product_id']) + 1
            : 0;

        $pdo = ($this->pdoFactory)();
        $stmt = $pdo->prepare(
            'INSERT INTO product_launches
                (product_id, organization_id, submitted_by_user_id, title, launch_notes,
                 launch_date, status, launch_option, queue_priority, relaunch_number)
             VALUES
                (:product_id, :org_id, :user_id, :title, :launch_notes,
                 :launch_date, :status, :launch_option, :queue_priority, :relaunch_number)'
        );
        $stmt->execute([
            'product_id' => (int) $data['product_id'],
            'org_id' => $orgId,
            'user_id' => $userId,
            'title' => $data['title'] ?? null,
            'launch_notes' => $data['launch_notes'] ?? null,
            'launch_date' => $data['launch_date'],
            'status' => $data['status'] ?? 'pending_review',
            'launch_option' => $option,
            'queue_priority' => $priority,
            'relaunch_number' => $relaunchNum,
        ]);

        return (int) $pdo->lastInsertId();
    }

    // ---- Rankings recalculation & badge awarding ----
    public function recalculateRankings(string $periodType): array
    {
        $intervalSql = match ($periodType) {
            'daily' => 'INTERVAL 1 DAY',
            'weekly' => 'INTERVAL 7 DAY',
            'monthly' => 'INTERVAL 30 DAY',
            'yearly' => 'INTERVAL 365 DAY',
            default => 'INTERVAL 1 DAY',
        };
        $periodKey = match ($periodType) {
            'daily' => gmdate('Y-m-d'),
            'weekly' => gmdate('o-\WW'),
            'monthly' => gmdate('Y-m'),
            'yearly' => gmdate('Y'),
            default => gmdate('Y-m-d'),
        };

        $pdo = ($this->pdoFactory)();
        $rows = $pdo->query(
            "SELECT l.id AS launch_id, l.product_id, l.votes_count, l.comments_count,
                    (l.votes_count * 1.0 + l.comments_count * 0.5) AS score
             FROM product_launches l
             WHERE l.deleted_at IS NULL
               AND l.status IN ('live', 'completed')
               AND l.launch_date >= DATE_SUB(CURDATE(), {$intervalSql})
             ORDER BY score DESC, l.votes_count DESC
             LIMIT 100"
        )->fetchAll();

        $upsertRank = $pdo->prepare(
            'INSERT INTO launch_rankings
                (launch_id, product_id, period_type, period_key, rank_position, score, votes_snapshot)
             VALUES
                (:lid, :pid, :ptype, :pkey, :pos, :score, :votes)
             ON DUPLICATE KEY UPDATE
                rank_position = VALUES(rank_position),
                score = VALUES(score),
                votes_snapshot = VALUES(votes_snapshot),
                calculated_at = NOW()'
        );

        $badgesAwarded = 0;
        foreach ($rows as $index => $row) {
            $rank = $index + 1;
            $upsertRank->execute([
                'lid' => (int) $row['launch_id'],
                'pid' => (int) $row['product_id'],
                'ptype' => $periodType,
                'pkey' => $periodKey,
                'pos' => $rank,
                'score' => (float) $row['score'],
                'votes' => (int) $row['votes_count'],
            ]);

            $badgeCode = match (true) {
                $periodType === 'daily' && $rank === 1 => 'daily_1',
                $periodType === 'daily' && $rank <= 3 => 'daily_top3',
                $periodType === 'weekly' && $rank === 1 => 'weekly_1',
                $periodType === 'monthly' && $rank === 1 => 'monthly_1',
                $periodType === 'yearly' && $rank === 1 => 'yearly_1',
                default => null,
            };

            if ($badgeCode !== null) {
                $badgeStmt = $pdo->prepare('SELECT id FROM launch_badges WHERE code = :code LIMIT 1');
                $badgeStmt->execute(['code' => $badgeCode]);
                $badgeId = $badgeStmt->fetchColumn();
                if ($badgeId !== false) {
                    $pdo->prepare(
                        'INSERT IGNORE INTO product_launch_badges (launch_id, product_id, badge_id, period_key)
                         VALUES (:lid, :pid, :bid, :pkey)'
                    )->execute([
                        'lid' => (int) $row['launch_id'],
                        'pid' => (int) $row['product_id'],
                        'bid' => (int) $badgeId,
                        'pkey' => $periodKey,
                    ]);
                    $badgesAwarded++;
                }
            }
        }

        return [
            'period_type' => $periodType,
            'period_key' => $periodKey,
            'ranked_count' => count($rows),
            'badges_awarded' => $badgesAwarded,
        ];
    }

    public function getBadgesForProduct(int $productId): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT b.code, b.label, b.period_type, b.color_token, plb.period_key, plb.awarded_at
             FROM product_launch_badges plb
             INNER JOIN launch_badges b ON b.id = plb.badge_id
             WHERE plb.product_id = :pid
             ORDER BY plb.awarded_at DESC'
        );
        $stmt->execute(['pid' => $productId]);
        return $stmt->fetchAll();
    }
}
