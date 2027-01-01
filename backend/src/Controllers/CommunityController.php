<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\EngagementRepository;
use App\Repositories\ProductRepository;
use App\Support\Pagination;
use App\Support\ResponseFormatter;
use App\Support\Slugger;
use App\Validation\Validator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class CommunityController
{
    public function __construct(
        private readonly EngagementRepository $engagement,
        private readonly ProductRepository $products
    ) {
    }

    // ---- Reviews ----
    public function listReviews(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $pagination = Pagination::fromQuery($request->getQueryParams());
        $items = $this->engagement->listReviewsForProduct((int) $args['productId'], $pagination->perPage, $pagination->offset);
        return ResponseFormatter::json($response, $items, 200, ['page' => $pagination->page]);
    }

    public function storeReview(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'rating' => 'required|int|between:1,5',
            'title' => 'required|min:3|max:160',
            'body' => 'required|min:10|max:5000',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $id = $this->engagement->upsertReview((int) $args['productId'], (int) $authUser['id'], $body);
        return ResponseFormatter::json($response, ['id' => $id], 201);
    }

    public function deleteReview(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        if (!$this->engagement->softDeleteReview((int) $args['id'], (int) $authUser['id'])) {
            return ResponseFormatter::error($response, 'Review not found.', 404);
        }
        return ResponseFormatter::json($response, ['deleted' => true]);
    }

    // ---- Comments ----
    public function listComments(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $type = (string) $args['entityType'];
        if (!in_array($type, ['product', 'launch', 'discussion', 'review'], true)) {
            return ResponseFormatter::error($response, 'Invalid entity type.', 422);
        }

        return ResponseFormatter::json($response, $this->engagement->listComments($type, (int) $args['entityId']));
    }

    public function storeComment(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'entity_type' => 'required|in:product,launch,discussion,review',
            'entity_id' => 'required|int',
            'body' => 'required|min:2|max:3000',
            'parent_id' => 'nullable|int',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $id = $this->engagement->createComment(
            (int) $authUser['id'],
            (string) $body['entity_type'],
            (int) $body['entity_id'],
            trim((string) $body['body']),
            isset($body['parent_id']) ? (int) $body['parent_id'] : null
        );

        return ResponseFormatter::json($response, ['id' => $id], 201);
    }

    public function deleteComment(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        if (!$this->engagement->softDeleteComment((int) $args['id'], (int) $authUser['id'])) {
            return ResponseFormatter::error($response, 'Comment not found.', 404);
        }
        return ResponseFormatter::json($response, ['deleted' => true]);
    }

    // ---- Discussions ----
    public function listDiscussions(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $params = $request->getQueryParams();
        $pagination = Pagination::fromQuery($params);
        $items = $this->engagement->listDiscussions(
            isset($params['topic']) ? (string) $params['topic'] : null,
            isset($params['q']) ? trim((string) $params['q']) : null,
            $pagination->perPage,
            $pagination->offset
        );

        return ResponseFormatter::json($response, $items, 200, ['page' => $pagination->page]);
    }

    public function showDiscussion(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $discussion = $this->engagement->findDiscussionBySlug((string) $args['slug']);
        if ($discussion === null) {
            return ResponseFormatter::error($response, 'Discussion not found.', 404);
        }
        return ResponseFormatter::json($response, $discussion);
    }

    public function storeDiscussion(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'title' => 'required|min:5|max:200',
            'body' => 'required|min:15|max:10000',
            'topic' => 'nullable|max:64',
            'product_id' => 'nullable|int',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $id = $this->engagement->createDiscussion((int) $authUser['id'], null, [
            'title' => trim((string) $body['title']),
            'slug' => Slugger::make((string) $body['title'], true),
            'body' => trim((string) $body['body']),
            'topic' => isset($body['topic']) ? trim((string) $body['topic']) : 'general',
            'product_id' => $body['product_id'] ?? null,
        ]);

        return ResponseFormatter::json($response, ['id' => $id], 201);
    }

    // ---- Deals ----
    public function listDeals(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $pagination = Pagination::fromQuery($request->getQueryParams());
        $items = $this->engagement->listActiveDeals($pagination->perPage, $pagination->offset);
        return ResponseFormatter::json($response, $items, 200, ['page' => $pagination->page]);
    }

    public function storeDeal(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'product_id' => 'required|int',
            'title' => 'required|min:4|max:180',
            'discount_label' => 'required|min:2|max:60',
            'deal_url' => 'required|url|max:500',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        if ($this->products->findByIdForOrg((int) $body['product_id'], $orgId) === null) {
            return ResponseFormatter::error($response, 'Product not found in active organization.', 404);
        }

        $id = $this->engagement->createDealForOrg($orgId, [
            'product_id' => (int) $body['product_id'],
            'title' => trim((string) $body['title']),
            'slug' => Slugger::make((string) $body['title'], true),
            'description' => $body['description'] ?? null,
            'discount_label' => trim((string) $body['discount_label']),
            'coupon_code' => $body['coupon_code'] ?? null,
            'deal_url' => trim((string) $body['deal_url']),
            'expires_at' => $body['expires_at'] ?? null,
        ]);

        return ResponseFormatter::json($response, ['id' => $id], 201);
    }
}
