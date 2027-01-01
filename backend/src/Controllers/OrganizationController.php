<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\OrganizationRepository;
use App\Services\OrganizationService;
use App\Services\PlanQuotaService;
use App\Support\ResponseFormatter;
use App\Validation\Validator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class OrganizationController
{
    public function __construct(
        private readonly OrganizationService $service,
        private readonly OrganizationRepository $organizations,
        private readonly ?PlanQuotaService $quotas = null
    ) {
    }

    public function index(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        return ResponseFormatter::json($response, $this->service->listForUser((int) $authUser['id']));
    }

    public function store(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'name' => 'required|min:2|max:150',
            'description' => 'nullable|max:1000',
            'website_url' => 'nullable|url|max:500',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $org = $this->service->create((int) $authUser['id'], $body, $request);
        return ResponseFormatter::json($response, $org, 201);
    }

    public function switchActive(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, ['organization_id' => 'required|int']);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $result = $this->service->switchActive((int) $authUser['id'], (int) $body['organization_id'], $request);
        return ResponseFormatter::json($response, $result);
    }

    public function current(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        return ResponseFormatter::json($response, [
            'organization' => $this->organizations->findById($orgId),
            'roles' => $request->getAttribute('tenant_roles'),
            'permissions' => $request->getAttribute('tenant_permissions'),
        ]);
    }

    public function updateCurrent(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'name' => 'required|min:2|max:150',
            'description' => 'nullable|max:1000',
            'website_url' => 'nullable|url|max:500',
            'logo_url' => 'nullable|url|max:500',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $this->organizations->update($orgId, $body);
        return ResponseFormatter::json($response, $this->organizations->findById($orgId));
    }

    public function deleteCurrent(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $this->organizations->softDelete($orgId);
        return ResponseFormatter::json($response, ['deleted' => true]);
    }

    public function roles(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return ResponseFormatter::json($response, $this->organizations->listTenantRoles());
    }

    public function members(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        return ResponseFormatter::json($response, $this->organizations->listMembers($orgId));
    }

    public function addMember(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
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

        $memberId = $this->service->addMemberByEmail(
            $orgId,
            (int) $authUser['id'],
            (string) $body['email'],
            (string) $body['role_slug'],
            $request
        );

        return ResponseFormatter::json($response, ['member_id' => $memberId], 201);
    }

    public function updateMemberRole(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'role_slug' => 'required|in:tenant_owner,tenant_admin,product_manager,editor,analyst,member',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $this->service->updateMemberRole(
            $orgId,
            (int) $authUser['id'],
            (int) $args['memberId'],
            (string) $body['role_slug'],
            $request
        );

        return ResponseFormatter::json($response, ['updated' => true]);
    }

    public function removeMember(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $removed = $this->organizations->removeMember($orgId, (int) $args['memberId']);
        if (!$removed) {
            return ResponseFormatter::error($response, 'Organization member not found.', 404);
        }

        return ResponseFormatter::json($response, ['removed' => true]);
    }
}
