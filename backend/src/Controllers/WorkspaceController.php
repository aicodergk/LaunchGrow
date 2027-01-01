<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\CommunityWorkspaceRepository;
use App\Repositories\OrganizationRepository;
use App\Services\PlanQuotaService;
use App\Support\AuditLogger;
use App\Support\Pagination;
use App\Support\ResponseFormatter;
use App\Support\Slugger;
use App\Validation\Validator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class WorkspaceController
{
    public function __construct(
        private readonly CommunityWorkspaceRepository $repo,
        private readonly OrganizationRepository $organizations,
        private readonly AuditLogger $audit,
        private readonly ?PlanQuotaService $quotas = null
    ) {
    }

    // ---- Follows & Likes ----
    public function toggleFollow(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $followerId = (int) $authUser['id'];
        $targetId = (int) $args['userId'];

        if ($followerId === $targetId) {
            return ResponseFormatter::error($response, 'You cannot follow yourself.', 422);
        }

        return ResponseFormatter::json($response, $this->repo->toggleFollow($followerId, $targetId));
    }

    public function toggleLike(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'entity_type' => 'required|in:discussion,comment,review',
            'entity_id' => 'required|int',
        ]);
        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $result = $this->repo->toggleLike(
            (int) $authUser['id'],
            (string) $body['entity_type'],
            (int) $body['entity_id']
        );
        return ResponseFormatter::json($response, $result);
    }

    // ---- Collections ----
    public function listCollections(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return ResponseFormatter::json($response, $this->repo->listPublicCollections());
    }

    public function createCollection(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'name' => 'required|min:2|max:120',
            'description' => 'nullable|max:300',
        ]);
        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $id = $this->repo->createCollection(
            (int) $authUser['id'],
            trim((string) $body['name']),
            Slugger::make((string) $body['name'], true),
            isset($body['description']) ? trim((string) $body['description']) : null,
            (bool) ($body['is_public'] ?? true)
        );

        return ResponseFormatter::json($response, ['id' => $id], 201);
    }

    public function addCollectionItem(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, ['product_id' => 'required|int']);
        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $ok = $this->repo->addItemToCollection(
            (int) $args['id'],
            (int) $authUser['id'],
            (int) $body['product_id'],
            isset($body['note']) ? trim((string) $body['note']) : null
        );
        if (!$ok) {
            return ResponseFormatter::error($response, 'Collection not found.', 404);
        }

        return ResponseFormatter::json($response, ['added' => true], 201);
    }

    // ---- Reporting & Moderation ----
    public function submitReport(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'entity_type' => 'required|in:product,launch,discussion,comment,review,user',
            'entity_id' => 'required|int',
            'reason' => 'required|in:spam,harassment,misleading,copyright,other',
            'details' => 'nullable|max:2000',
        ]);
        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $id = $this->repo->createReport(
            (int) $authUser['id'],
            (string) $body['entity_type'],
            (int) $body['entity_id'],
            (string) $body['reason'],
            isset($body['details']) ? trim((string) $body['details']) : null
        );
        $this->audit->log('content.reported', (int) $authUser['id'], null, (string) $body['entity_type'], (int) $body['entity_id'], ['reason' => $body['reason']], $request);

        return ResponseFormatter::json($response, ['id' => $id], 201);
    }

    public function listReports(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $pagination = Pagination::fromQuery($request->getQueryParams());
        return ResponseFormatter::json($response, $this->repo->listReports($pagination->perPage, $pagination->offset));
    }

    public function resolveReport(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'status' => 'required|in:reviewing,resolved,dismissed',
            'resolution_notes' => 'nullable|max:500',
        ]);
        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        if (!$this->repo->resolveReport((int) $args['id'], (int) $authUser['id'], (string) $body['status'], $body['resolution_notes'] ?? null)) {
            return ResponseFormatter::error($response, 'Report not found.', 404);
        }
        return ResponseFormatter::json($response, ['updated' => true]);
    }

    // ---- Tenant Invitations, Permissions Matrix, Activity Logs ----
    public function listInvitations(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        return ResponseFormatter::json($response, $this->repo->listInvitationsForOrg($orgId));
    }

    public function createInvitation(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'email' => 'required|email',
            'role_slug' => 'required|in:tenant_admin,product_manager,editor,analyst,member',
        ]);
        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        if ($this->quotas !== null) {
            $this->quotas->assertCanAddMember($orgId);
        }

        $roleId = $this->organizations->findTenantRoleIdBySlug((string) $body['role_slug']);
        if ($roleId === null) {
            return ResponseFormatter::error($response, 'Invalid role.', 422);
        }

        // Store only SHA-256 hash of invitation token in DB
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $email = strtolower(trim((string) $body['email']));

        $id = $this->repo->createInvitation($orgId, $email, $roleId, $tokenHash, (int) $authUser['id']);
        $this->audit->log(
            'org.invitation_sent',
            (int) $authUser['id'],
            $orgId,
            'organization_invitation',
            $id,
            ['email' => $email, 'role_slug' => $body['role_slug']],
            $request
        );

        return ResponseFormatter::json($response, [
            'id' => $id,
            'email' => $email,
            'role_slug' => $body['role_slug'],
            'status' => 'pending',
        ], 201);
    }

    public function revokeInvitation(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $authUser = (array) $request->getAttribute('auth_user');
        if (!$this->repo->revokeInvitation($orgId, (int) $args['id'])) {
            return ResponseFormatter::error($response, 'Invitation not found.', 404);
        }
        $this->audit->log('org.invitation_revoked', (int) $authUser['id'], $orgId, 'organization_invitation', (int) $args['id'], [], $request);
        return ResponseFormatter::json($response, ['revoked' => true]);
    }

    public function rolePermissions(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return ResponseFormatter::json($response, $this->repo->getTenantRolePermissions());
    }

    public function activityLogs(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $pagination = Pagination::fromQuery($request->getQueryParams());
        return ResponseFormatter::json(
            $response,
            $this->repo->listActivityLogsForOrg($orgId, $pagination->perPage, $pagination->offset),
            200,
            ['page' => $pagination->page]
        );
    }
}
