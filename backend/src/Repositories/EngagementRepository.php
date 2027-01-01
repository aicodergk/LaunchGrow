<?php

declare(strict_types=1);

namespace App\Repositories;

use Closure;
use PDO;

final class EngagementRepository
{
    /** @param Closure(): PDO $pdoFactory */
    public function __construct(private readonly Closure $pdoFactory)
    {
    }

    // ---- Reviews ----
    public function listReviewsForProduct(int $productId, int $limit, int $offset): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT r.id, r.product_id, r.user_id, r.rating, r.title, r.body, r.pros, r.cons,
                    r.helpful_count, r.created_at, u.name AS author_name, u.username AS author_username
             FROM reviews r
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.product_id = :pid AND r.status = "published" AND r.deleted_at IS NULL
             ORDER BY r.created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':pid', $productId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function upsertReview(int $productId, int $userId, array $data): int
    {
        $pdo = ($this->pdoFactory)();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO reviews (product_id, user_id, rating, title, body, pros, cons, status)
                 VALUES (:pid, :uid, :rating, :title, :body, :pros, :cons, "published")
                 ON DUPLICATE KEY UPDATE
                    rating = VALUES(rating),
                    title = VALUES(title),
                    body = VALUES(body),
                    pros = VALUES(pros),
                    cons = VALUES(cons),
                    deleted_at = NULL'
            );
            $stmt->execute([
                'pid' => $productId,
                'uid' => $userId,
                'rating' => (int) $data['rating'],
                'title' => $data['title'],
                'body' => $data['body'],
                'pros' => $data['pros'] ?? null,
                'cons' => $data['cons'] ?? null,
            ]);
            $reviewId = (int) $pdo->lastInsertId();

            $this->recalculateProductRating($pdo, $productId);
            $pdo->commit();

            return $reviewId;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function softDeleteReview(int $reviewId, int $userId): bool
    {
        $pdo = ($this->pdoFactory)();
        $find = $pdo->prepare('SELECT product_id FROM reviews WHERE id = :id AND user_id = :uid AND deleted_at IS NULL');
        $find->execute(['id' => $reviewId, 'uid' => $userId]);
        $productId = $find->fetchColumn();
        if ($productId === false) {
            return false;
        }

        $pdo->prepare('UPDATE reviews SET deleted_at = NOW() WHERE id = :id')->execute(['id' => $reviewId]);
        $this->recalculateProductRating($pdo, (int) $productId);
        return true;
    }

    private function recalculateProductRating(PDO $pdo, int $productId): void
    {
        $agg = $pdo->prepare(
            'SELECT COUNT(*) AS cnt, COALESCE(AVG(rating), 0) AS avg_rating
             FROM reviews WHERE product_id = :pid AND status = "published" AND deleted_at IS NULL'
        );
        $agg->execute(['pid' => $productId]);
        $row = $agg->fetch();

        $pdo->prepare(
            'UPDATE products SET reviews_count = :cnt, average_rating = :avg WHERE id = :pid'
        )->execute([
            'cnt' => (int) $row['cnt'],
            'avg' => round((float) $row['avg_rating'], 2),
            'pid' => $productId,
        ]);
    }

    // ---- Comments ----
    public function listComments(string $entityType, int $entityId): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT c.id, c.parent_id, c.entity_type, c.entity_id, c.body, c.likes_count, c.created_at,
                    u.name AS author_name, u.username AS author_username
             FROM comments c
             INNER JOIN users u ON u.id = c.user_id
             WHERE c.entity_type = :type AND c.entity_id = :eid AND c.status = "published" AND c.deleted_at IS NULL
             ORDER BY c.created_at ASC'
        );
        $stmt->execute(['type' => $entityType, 'eid' => $entityId]);
        return $stmt->fetchAll();
    }

    public function createComment(int $userId, string $entityType, int $entityId, string $body, ?int $parentId): int
    {
        $pdo = ($this->pdoFactory)();
        $stmt = $pdo->prepare(
            'INSERT INTO comments (user_id, parent_id, entity_type, entity_id, body, status)
             VALUES (:uid, :parent_id, :type, :eid, :body, "published")'
        );
        $stmt->execute([
            'uid' => $userId,
            'parent_id' => $parentId,
            'type' => $entityType,
            'eid' => $entityId,
            'body' => $body,
        ]);
        $commentId = (int) $pdo->lastInsertId();

        if ($entityType === 'product') {
            $pdo->prepare('UPDATE products SET comments_count = comments_count + 1 WHERE id = :id')
                ->execute(['id' => $entityId]);
        } elseif ($entityType === 'launch') {
            $pdo->prepare('UPDATE product_launches SET comments_count = comments_count + 1 WHERE id = :id')
                ->execute(['id' => $entityId]);
        } elseif ($entityType === 'discussion') {
            $pdo->prepare('UPDATE discussions SET comments_count = comments_count + 1 WHERE id = :id')
                ->execute(['id' => $entityId]);
        }

        return $commentId;
    }

    public function softDeleteComment(int $commentId, int $userId): bool
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'UPDATE comments SET deleted_at = NOW() WHERE id = :id AND user_id = :uid AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $commentId, 'uid' => $userId]);
        return $stmt->rowCount() > 0;
    }

    // ---- Discussions ----
    public function listDiscussions(?string $topic, ?string $search, int $limit, int $offset): array
    {
        $conditions = ['d.deleted_at IS NULL', 'd.status <> "hidden"'];
        $params = [];

        if ($topic !== null && $topic !== '') {
            $conditions[] = 'd.topic = :topic';
            $params['topic'] = $topic;
        }
        if ($search !== null && $search !== '') {
            $conditions[] = '(d.title LIKE :search OR d.body LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        $where = implode(' AND ', $conditions);
        $stmt = ($this->pdoFactory)()->prepare(
            "SELECT d.id, d.topic, d.title, d.slug, d.body, d.is_pinned, d.status,
                    d.likes_count, d.comments_count, d.created_at,
                    u.name AS author_name, u.username AS author_username
             FROM discussions d
             INNER JOIN users u ON u.id = d.author_user_id
             WHERE {$where}
             ORDER BY d.is_pinned DESC, d.created_at DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function findDiscussionBySlug(string $slug): ?array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT d.*, u.name AS author_name, u.username AS author_username
             FROM discussions d
             INNER JOIN users u ON u.id = d.author_user_id
             WHERE d.slug = :slug AND d.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function createDiscussion(int $authorUserId, ?int $orgId, array $data): int
    {
        $pdo = ($this->pdoFactory)();
        $stmt = $pdo->prepare(
            'INSERT INTO discussions (organization_id, author_user_id, product_id, topic, title, slug, body, status)
             VALUES (:org_id, :author_id, :product_id, :topic, :title, :slug, :body, "open")'
        );
        $stmt->execute([
            'org_id' => $orgId,
            'author_id' => $authorUserId,
            'product_id' => isset($data['product_id']) ? (int) $data['product_id'] : null,
            'topic' => $data['topic'] ?? 'general',
            'title' => $data['title'],
            'slug' => $data['slug'],
            'body' => $data['body'],
        ]);

        return (int) $pdo->lastInsertId();
    }

    // ---- Deals ----
    public function listActiveDeals(int $limit, int $offset): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT d.id, d.product_id, d.title, d.slug, d.description, d.discount_label,
                    d.coupon_code, d.deal_url, d.expires_at, d.claims_count,
                    p.name AS product_name, p.slug AS product_slug, p.logo_url
             FROM deals d
             INNER JOIN products p ON p.id = d.product_id
             WHERE d.status = "active" AND d.deleted_at IS NULL
               AND (d.expires_at IS NULL OR d.expires_at > NOW())
             ORDER BY d.created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function createDealForOrg(int $orgId, array $data): int
    {
        $pdo = ($this->pdoFactory)();
        $stmt = $pdo->prepare(
            'INSERT INTO deals (organization_id, product_id, title, slug, description, discount_label, coupon_code, deal_url, expires_at, status)
             VALUES (:org_id, :product_id, :title, :slug, :description, :discount_label, :coupon_code, :deal_url, :expires_at, "active")'
        );
        $stmt->execute([
            'org_id' => $orgId,
            'product_id' => (int) $data['product_id'],
            'title' => $data['title'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?? null,
            'discount_label' => $data['discount_label'],
            'coupon_code' => $data['coupon_code'] ?? null,
            'deal_url' => $data['deal_url'],
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        return (int) $pdo->lastInsertId();
    }
}
