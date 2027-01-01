<?php

declare(strict_types=1);

namespace App\Repositories;

use Closure;
use PDO;

final class CategoryRepository
{
    /** @param Closure(): PDO $pdoFactory */
    public function __construct(private readonly Closure $pdoFactory)
    {
    }

    public function all(): array
    {
        $stmt = ($this->pdoFactory)()->query(
            'SELECT c.id, c.parent_id, c.name, c.slug, c.description, c.icon,
                    COUNT(p.id) AS product_count
             FROM product_categories c
             LEFT JOIN products p
               ON p.category_id = c.id AND p.status = "published" AND p.deleted_at IS NULL
             WHERE c.deleted_at IS NULL
             GROUP BY c.id
             ORDER BY c.sort_order ASC, c.name ASC'
        );

        return $stmt->fetchAll();
    }

    public function existsById(int $id): bool
    {
        $stmt = ($this->pdoFactory)()->prepare(
            'SELECT 1 FROM product_categories WHERE id = :id AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetchColumn() !== false;
    }
}
