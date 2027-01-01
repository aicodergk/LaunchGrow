<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\PlanQuotaService;
use App\Services\ProductService;
use App\Support\Pagination;
use App\Support\ResponseFormatter;
use App\Validation\Validator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class ProductController
{
    public function __construct(
        private readonly ProductService $products,
        private readonly ?PlanQuotaService $quotas = null
    ) {
    }

    public function index(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $params = $request->getQueryParams();
        $pagination = Pagination::fromQuery($params);

        $result = $this->products->listPublic(
            isset($params['category']) ? (string) $params['category'] : null,
            isset($params['q']) ? trim((string) $params['q']) : null,
            isset($params['pricing']) ? (string) $params['pricing'] : null,
            isset($params['sort']) ? (string) $params['sort'] : 'popular',
            $pagination->perPage,
            $pagination->offset
        );

        return ResponseFormatter::json($response, $result['items'], 200, $pagination->meta($result['total']));
    }

    public function show(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        return ResponseFormatter::json($response, $this->products->getBySlug((string) $args['slug']));
    }

    public function orgIndex(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $pagination = Pagination::fromQuery($request->getQueryParams());
        $items = $this->products->listForOrganization($orgId, $pagination->perPage, $pagination->offset);

        return ResponseFormatter::json($response, $items, 200, ['page' => $pagination->page]);
    }

    public function store(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'category_id' => 'required|int',
            'name' => 'required|min:2|max:150',
            'tagline' => 'required|min:6|max:180',
            'description' => 'required|min:20',
            'website_url' => 'required|url|max:500',
            'pricing_model' => 'nullable|in:free,freemium,paid,open_source,custom',
            'status' => 'nullable|in:draft,pending_review',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        if ($this->quotas !== null) {
            $this->quotas->assertCanCreateProduct($orgId);
        }

        $productId = $this->products->createForOrg($orgId, (int) $authUser['id'], $body, $request);
        return ResponseFormatter::json($response, ['id' => $productId], 201);
    }

    public function update(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'category_id' => 'nullable|int',
            'name' => 'nullable|min:2|max:150',
            'tagline' => 'nullable|min:6|max:180',
            'website_url' => 'nullable|url|max:500',
            'pricing_model' => 'nullable|in:free,freemium,paid,open_source,custom',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $this->products->updateForOrg($orgId, (int) $authUser['id'], (int) $args['id'], $body, $request);
        return ResponseFormatter::json($response, ['updated' => true]);
    }

    public function destroy(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $authUser = (array) $request->getAttribute('auth_user');
        $this->products->deleteForOrg($orgId, (int) $authUser['id'], (int) $args['id'], $request);

        return ResponseFormatter::json($response, ['deleted' => true]);
    }

    public function addFeature(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'title' => 'required|min:2|max:120',
            'description' => 'nullable|max:255',
            'sort_order' => 'nullable|int',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $featureId = $this->products->addFeatureForOrg($orgId, (int) $args['id'], $body);
        return ResponseFormatter::json($response, ['id' => $featureId], 201);
    }
}
