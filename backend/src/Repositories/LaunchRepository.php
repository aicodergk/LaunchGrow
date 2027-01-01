<?php

declare(strict_types=1);

namespace App\Repositories;

use Closure;
use PDO;

final class LaunchRepository
{
    /** @param Closure(): PDO $pdoFactory */
    public function __construct(private readonly Closure $pdoFactory)
    {
    }

    public function listPublic(?string $status, int $limit, int $offset): array
    {
        $conditions = ['l.deleted_at IS NULL', 'p.deleted_at IS NULL'];
        $params = [];

        if ($status !== null && in_array($status, ['scheduled', 'live', 'completed'], true)) {
            $conditions[] = 'l.status = :status';
            $params['status'] = $status;
        } else {
            $conditions[] = 'l.status IN ("live", "completed", "scheduled")';
        }

        $where = implode(' AND ', $conditions);
        $stmt = ($this->pdoFactory)()->prepare(
            "SELECT l.id, l.product_id, l.organization_id, l.title, l.launch_date, l.launched_at,
                    l.status, l.votes_count, l.comments_count,
                    p.name AS product_name, p.slug AS product_slug, p.tagline, p.logo_url,
                    p.pricing_model, c.name AS category_name, c.slug AS category_slug
             FROM product_launches l
             INNER JOIN products p ON p.id = l.product_id
             INNER JOIN product_categories c ON c.id = p.category_id
             WHERE {$where}
             ORDER BY l.launch_date DESC, l.votes_count DESC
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

    public function rankings(string $period, int $limit = 25): array
    {
        $intervalSql = match ($period) {
            'daily' => 'INTERVAL 1 DAY',
            'weekly' => 'INTERVAL 7 DAY',
            'monthly' => 'INTERVAL 30 DAY',
            'yearly' => 'INTERVAL 365 DAY',
            default => 'INTERVAL 1 DAY',
        };

        $stmt = ($this->pdoFactory)()->prepare(
            "SELECT l.id AS launch_id, l.product_id, l.launch_date, l.votes_count, l.comments_count,
                    p.name, p.slug, p.tagline, p.logo_url, p.pricing_model, p.average_rating,
                    c.name AS category_name, c.slug AS category_slug
             FROM product_launches l
             INNER JOIN products p ON p.id = l.product_id
             INNER JOIN product_categories c ON c.id = p.category_id
             WHERE l.deleted_at IS NULL
               AND p.deleted_at IS NULL
               AND l.status IN ('live', 'completed')
               AND l.launch_date >= DATE_SUB(CURDATE(), {$intervalSql})
             ORDER BY l.votes_count DESC, l.comments_count DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function findLaunch(int $launchId): ?array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT * FROM product_launches WHERE id = :id AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute(['id' => $launchId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function create(int $orgId, int $userId, array $data): int
    {
        $pdo = ($this->pdoFactory)();
        $stmt = $pdo->prepare(
            'INSERT INTO product_launches
                (product_id, organization_id, submitted_by_user_id, title, launch_notes, launch_date, status)
             VALUES
                (:product_id, :org_id, :user_id, :title, :launch_notes, :launch_date, :status)'
        );
        $stmt->execute([
            'product_id' => (int) $data['product_id'],
            'org_id' => $orgId,
            'user_id' => $userId,
            'title' => $data['title'] ?? null,
            'launch_notes' => $data['launch_notes'] ?? null,
            'launch_date' => $data['launch_date'],
            'status' => $data['status'] ?? 'pending_review',
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function toggleVote(int $launchId, int $productId, int $userId): array
    {
        $pdo = ($this->pdoFactory)();
        $pdo->beginTransaction();

        try {
            $check = $pdo->prepare(
                'SELECT id FROM launch_votes WHERE launch_id = :lid AND user_id = :uid LIMIT 1'
            );
            $check->execute(['lid' => $launchId, 'uid' => $userId]);
            $existingId = $check->fetchColumn();

            if ($existingId !== false) {
                $pdo->prepare('DELETE FROM launch_votes WHERE id = :id')->execute(['id' => $existingId]);
                $pdo->prepare('UPDATE product_launches SET votes_count = GREATEST(votes_count - 1, 0) WHERE id = :lid')
                    ->execute(['lid' => $launchId]);
                $pdo->prepare('UPDATE products SET upvotes_count = GREATEST(upvotes_count - 1, 0) WHERE id = :pid')
                    ->execute(['pid' => $productId]);
                $upvoted = false;
            } else {
                $pdo->prepare('INSERT INTO launch_votes (launch_id, product_id, user_id) VALUES (:lid, :pid, :uid)')
                    ->execute(['lid' => $launchId, 'pid' => $productId, 'uid' => $userId]);
                $pdo->prepare('UPDATE product_launches SET votes_count = votes_count + 1 WHERE id = :lid')
                    ->execute(['lid' => $launchId]);
                $pdo->prepare('UPDATE products SET upvotes_count = upvotes_count + 1 WHERE id = :pid')
                    ->execute(['pid' => $productId]);
                $upvoted = true;
            }

            $countStmt = $pdo->prepare('SELECT votes_count FROM product_launches WHERE id = :lid');
            $countStmt->execute(['lid' => $launchId]);
            $votesCount = (int) $countStmt->fetchColumn();

            $pdo->commit();
            return ['upvoted' => $upvoted, 'votes_count' => $votesCount];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
