<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\LaunchpadRepository;
use App\Repositories\ProductRepository;
use App\Support\AuditLogger;
use App\Support\ResponseFormatter;
use App\Validation\Validator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class LaunchpadController
{
    public function __construct(
        private readonly LaunchpadRepository $launchpad,
        private readonly ProductRepository $products,
        private readonly AuditLogger $audit
    ) {
    }

    public function tags(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return ResponseFormatter::json($response, $this->launchpad->listTags());
    }

    public function compare(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $raw = (string) ($request->getQueryParams()['slugs'] ?? '');
        $slugs = array_slice(array_filter(array_map('trim', explode(',', $raw))), 0, 4);

        if (count($slugs) < 1) {
            return ResponseFormatter::error($response, 'Provide at least one product slug to compare.', 422);
        }

        return ResponseFormatter::json($response, $this->launchpad->compareBySlugs($slugs));
    }

    public function alternativesDirectory(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return ResponseFormatter::json($response, $this->launchpad->listAlternativesDirectory());
    }

    public function productAlternatives(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        return ResponseFormatter::json(
            $response,
            $this->launchpad->listAlternativesForProductSlug((string) $args['slug'])
        );
    }

    public function syncTags(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $productId = (int) $args['id'];
        if ($this->products->findByIdForOrg($productId, $orgId) === null) {
            return ResponseFormatter::error($response, 'Product not found in active organization.', 404);
        }

        $body = (array) ($request->getParsedBody() ?? []);
        $tagIds = isset($body['tag_ids']) && is_array($body['tag_ids']) ? $body['tag_ids'] : [];
        $this->launchpad->syncProductTags($productId, array_map('intval', $tagIds));

        return ResponseFormatter::json($response, ['tags' => $this->launchpad->getTagsForProduct($productId)]);
    }

    public function addMedia(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $productId = (int) $args['id'];
        if ($this->products->findByIdForOrg($productId, $orgId) === null) {
            return ResponseFormatter::error($response, 'Product not found in active organization.', 404);
        }

        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'media_type' => 'required|in:logo,screenshot,gallery,video',
            'url' => 'required|url|max:500',
            'alt_text' => 'nullable|max:160',
            'sort_order' => 'nullable|int',
        ]);
        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $mediaId = $this->launchpad->addMedia(
            $productId,
            $orgId,
            (string) $body['media_type'],
            trim((string) $body['url']),
            isset($body['alt_text']) ? trim((string) $body['alt_text']) : null,
            (int) ($body['sort_order'] ?? 0)
        );

        return ResponseFormatter::json($response, ['id' => $mediaId], 201);
    }

    public function deleteMedia(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        if (!$this->launchpad->deleteMediaForOrg((int) $args['mediaId'], $orgId)) {
            return ResponseFormatter::error($response, 'Media item not found in active organization.', 404);
        }
        return ResponseFormatter::json($response, ['deleted' => true]);
    }

    public function recalculateRankings(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $period = (string) ($body['period_type'] ?? 'daily');
        if (!in_array($period, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
            return ResponseFormatter::error($response, 'Invalid ranking period.', 422);
        }

        $result = $this->launchpad->recalculateRankings($period);
        $this->audit->log('rankings.recalculated', (int) $authUser['id'], null, 'launch_rankings', null, $result, $request);

        return ResponseFormatter::json($response, $result);
    }
}
