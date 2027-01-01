<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Support\AppException;
use App\Support\AuditLogger;
use App\Support\Slugger;
use Psr\Http\Message\ServerRequestInterface;

final class ProductService
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
        private readonly AuditLogger $audit
    ) {
    }

    /** @return array{items: array, total: int} */
    public function listPublic(
        ?string $category,
        ?string $search,
        ?string $pricing,
        string $sort,
        int $limit,
        int $offset
    ): array {
        return $this->products->listPublic($category, $search, $pricing, $sort, $limit, $offset);
    }

    public function getBySlug(string $slug): array
    {
        $product = $this->products->findBySlug($slug);
        if ($product === null) {
            throw new AppException('Product not found.', 404);
        }
        return $product;
    }

    public function listForOrganization(int $orgId, int $limit, int $offset): array
    {
        return $this->products->listByOrganization($orgId, $limit, $offset);
    }

    public function createForOrg(int $orgId, int $userId, array $input, ServerRequestInterface $request): int
    {
        $categoryId = (int) $input['category_id'];
        if (!$this->categories->existsById($categoryId)) {
            throw new AppException('Selected category does not exist.', 422);
        }

        $productId = $this->products->create($orgId, $userId, [
            'category_id' => $categoryId,
            'name' => trim((string) $input['name']),
            'slug' => Slugger::make((string) $input['name'], true),
            'tagline' => trim((string) $input['tagline']),
            'description' => trim((string) $input['description']),
            'website_url' => trim((string) $input['website_url']),
            'logo_url' => $input['logo_url'] ?? null,
            'banner_url' => $input['banner_url'] ?? null,
            'pricing_model' => $input['pricing_model'] ?? 'freemium',
            'starting_price_cents' => $input['starting_price_cents'] ?? null,
            'status' => $input['status'] ?? 'draft',
        ]);

        $this->audit->log('product.created', $userId, $orgId, 'product', $productId, [], $request);
        return $productId;
    }

    public function updateForOrg(int $orgId, int $userId, int $productId, array $input, ServerRequestInterface $request): void
    {
        $existing = $this->products->findByIdForOrg($productId, $orgId);
        if ($existing === null) {
            throw new AppException('Product not found in active organization.', 404);
        }

        $categoryId = isset($input['category_id']) ? (int) $input['category_id'] : (int) $existing['category_id'];
        if (!$this->categories->existsById($categoryId)) {
            throw new AppException('Selected category does not exist.', 422);
        }

        $this->products->updateForOrg($productId, $orgId, [
            'category_id' => $categoryId,
            'name' => isset($input['name']) ? trim((string) $input['name']) : $existing['name'],
            'tagline' => isset($input['tagline']) ? trim((string) $input['tagline']) : $existing['tagline'],
            'description' => isset($input['description']) ? trim((string) $input['description']) : $existing['description'],
            'website_url' => isset($input['website_url']) ? trim((string) $input['website_url']) : $existing['website_url'],
            'logo_url' => $input['logo_url'] ?? $existing['logo_url'],
            'banner_url' => $input['banner_url'] ?? $existing['banner_url'],
            'pricing_model' => $input['pricing_model'] ?? $existing['pricing_model'],
            'starting_price_cents' => $input['starting_price_cents'] ?? $existing['starting_price_cents'],
            'status' => $input['status'] ?? $existing['status'],
        ]);

        $this->audit->log('product.updated', $userId, $orgId, 'product', $productId, [], $request);
    }

    public function deleteForOrg(int $orgId, int $userId, int $productId, ServerRequestInterface $request): void
    {
        if (!$this->products->softDeleteForOrg($productId, $orgId)) {
            throw new AppException('Product not found in active organization.', 404);
        }

        $this->audit->log('product.deleted', $userId, $orgId, 'product', $productId, [], $request);
    }

    public function addFeatureForOrg(int $orgId, int $productId, array $input): int
    {
        $existing = $this->products->findByIdForOrg($productId, $orgId);
        if ($existing === null) {
            throw new AppException('Product not found in active organization.', 404);
        }

        return $this->products->addFeature(
            $productId,
            $orgId,
            trim((string) $input['title']),
            isset($input['description']) ? trim((string) $input['description']) : null,
            (int) ($input['sort_order'] ?? 0)
        );
    }
}
