<?php

declare(strict_types=1);

namespace App\Repositories;

use Closure;
use PDO;

final class ProductRepository
{
    /** @param Closure(): PDO $pdoFactory */
    public function __construct(private readonly Closure $pdoFactory)
    {
    }

    /** @return array{items: array, total: int} */
    public function listPublic(
        ?string $categorySlug,
        ?string $search,
        ?string $pricingModel,
        string $sort,
        int $limit,
        int $offset
    ): array {
        $conditions = ['p.status = "published"', 'p.deleted_at IS NULL'];
        $params = [];

        if ($categorySlug !== null && $categorySlug !== '') {
            $conditions[] = 'c.slug = :category_slug';
            $params['category_slug'] = $categorySlug;
        }

        if ($pricingModel !== null && $pricingModel !== '') {
            $conditions[] = 'p.pricing_model = :pricing_model';
            $params['pricing_model'] = $pricingModel;
        }

        if ($search !== null && $search !== '') {
            $conditions[] = '(p.name LIKE :search OR p.tagline LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        $orderBy = match ($sort) {
            'newest' => 'p.created_at DESC',
            'rating' => 'p.average_rating DESC, p.reviews_count DESC',
            default => 'p.upvotes_count DESC, p.created_at DESC',
        };

        $where = implode(' AND ', $conditions);
        $pdo = ($this->pdoFactory)();

        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM products p
             INNER JOIN product_categories c ON c.id = p.category_id
             WHERE {$where}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT p.id, p.organization_id, p.name, p.slug, p.tagline, p.website_url,
                       p.logo_url, p.pricing_model, p.starting_price_cents, p.is_featured,
                       p.upvotes_count, p.reviews_count, p.average_rating, p.comments_count, p.created_at,
                       c.name AS category_name, c.slug AS category_slug,
                       o.name AS organization_name, o.slug AS organization_slug,
                       u.name AS maker_name, u.username AS maker_username
                FROM products p
                INNER JOIN product_categories c ON c.id = p.category_id
                INNER JOIN organizations o ON o.id = p.organization_id
                INNER JOIN users u ON u.id = p.created_by_user_id
                WHERE {$where}
                ORDER BY {$orderBy}
                LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    public function listByOrganization(int $orgId, int $limit, int $offset): array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT p.id, p.name, p.slug, p.tagline, p.pricing_model, p.status,
                    p.upvotes_count, p.reviews_count, p.average_rating, p.created_at,
                    c.name AS category_name, c.slug AS category_slug
             FROM products p
             INNER JOIN product_categories c ON c.id = p.category_id
             WHERE p.organization_id = :org_id AND p.deleted_at IS NULL
             ORDER BY p.created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':org_id', $orgId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    o.name AS organization_name, o.slug AS organization_slug,
                    u.name AS maker_name, u.username AS maker_username
             FROM products p
             INNER JOIN product_categories c ON c.id = p.category_id
             INNER JOIN organizations o ON o.id = p.organization_id
             INNER JOIN users u ON u.id = p.created_by_user_id
             WHERE p.slug = :slug AND p.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }

        $featStmt = ($this->pdoFactory)()->prepare(
            'SELECT id, title, description, sort_order
             FROM product_features
             WHERE product_id = :pid
             ORDER BY sort_order ASC, id ASC'
        );
        $featStmt->execute(['pid' => $row['id']]);
        $row['features'] = $featStmt->fetchAll();

        return $row;
    }

    public function findByIdForOrg(int $productId, int $orgId): ?array
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT * FROM products
             WHERE id = :id AND organization_id = :org_id AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['id' => $productId, 'org_id' => $orgId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function create(int $orgId, int $userId, array $data): int
    {
        $pdo = ($this->pdoFactory)();
        $stmt = $pdo->prepare(
            'INSERT INTO products
                (organization_id, created_by_user_id, category_id, name, slug, tagline, description,
                 website_url, logo_url, banner_url, pricing_model, starting_price_cents, status)
             VALUES
                (:org_id, :user_id, :category_id, :name, :slug, :tagline, :description,
                 :website_url, :logo_url, :banner_url, :pricing_model, :starting_price_cents, :status)'
        );
        $stmt->execute([
            'org_id' => $orgId,
            'user_id' => $userId,
            'category_id' => (int) $data['category_id'],
            'name' => $data['name'],
            'slug' => $data['slug'],
            'tagline' => $data['tagline'],
            'description' => $data['description'],
            'website_url' => $data['website_url'],
            'logo_url' => $data['logo_url'] ?? null,
            'banner_url' => $data['banner_url'] ?? null,
            'pricing_model' => $data['pricing_model'] ?? 'freemium',
            'starting_price_cents' => isset($data['starting_price_cents']) ? (int) $data['starting_price_cents'] : null,
            'status' => $data['status'] ?? 'draft',
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function updateForOrg(int $productId, int $orgId, array $data): bool
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'UPDATE products
             SET category_id = :category_id, name = :name, tagline = :tagline, description = :description,
                 website_url = :website_url, logo_url = :logo_url, banner_url = :banner_url,
                 pricing_model = :pricing_model, starting_price_cents = :starting_price_cents, status = :status
             WHERE id = :id AND organization_id = :org_id AND deleted_at IS NULL'
        );
        $stmt->execute([
            'id' => $productId,
            'org_id' => $orgId,
            'category_id' => (int) $data['category_id'],
            'name' => $data['name'],
            'tagline' => $data['tagline'],
            'description' => $data['description'],
            'website_url' => $data['website_url'],
            'logo_url' => $data['logo_url'] ?? null,
            'banner_url' => $data['banner_url'] ?? null,
            'pricing_model' => $data['pricing_model'],
            'starting_price_cents' => isset($data['starting_price_cents']) ? (int) $data['starting_price_cents'] : null,
            'status' => $data['status'],
        ]);

        return $stmt->rowCount() > 0;
    }

    public function softDeleteForOrg(int $productId, int $orgId): bool
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'UPDATE products SET deleted_at = NOW(), status = "archived"
             WHERE id = :id AND organization_id = :org_id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $productId, 'org_id' => $orgId]);
        return $stmt->rowCount() > 0;
    }

    public function addFeature(int $productId, int $orgId, string $title, ?string $description, int $sortOrder): int
    {
        $pdo = ($this->pdoFactory)();
        $stmt = $pdo->prepare(
            'INSERT INTO product_features (product_id, organization_id, title, description, sort_order)
             VALUES (:pid, :org_id, :title, :description, :sort_order)'
        );
        $stmt->execute([
            'pid' => $productId,
            'org_id' => $orgId,
            'title' => $title,
            'description' => $description,
            'sort_order' => $sortOrder,
        ]);

        return (int) $pdo->lastInsertId();
    }
}
