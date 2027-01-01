<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Repositories\OrganizationRepository;
use App\Support\ResponseFormatter;
use App\Support\SessionManager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

/**
 * Resolves the active tenant organization strictly from the authenticated user's
 * server-side session and verified organization_members row.
 * NEVER trusts organization_id supplied in request body, query string, or headers.
 */
final class TenantMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly SessionManager $session,
        private readonly OrganizationRepository $organizations
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $authUser = $request->getAttribute('auth_user');
        if (!is_array($authUser)) {
            return ResponseFormatter::error(new Response(), 'Authentication required.', 401);
        }

        $userId = (int) $authUser['id'];
        $activeOrgId = $this->session->getActiveOrganizationId();

        // Fallback to user's first active organization if none selected in session
        if ($activeOrgId === null) {
            $firstOrg = $this->organizations->findFirstActiveOrgForUser($userId);
            if ($firstOrg !== null) {
                $activeOrgId = (int) $firstOrg['id'];
                $this->session->setActiveOrganizationId($activeOrgId);
            }
        }

        if ($activeOrgId === null) {
            return ResponseFormatter::error(new Response(), 'No active organization membership found.', 403);
        }

        $membership = $this->organizations->findActiveMembership($activeOrgId, $userId);
        if ($membership === null) {
            $this->session->clearActiveOrganization();
            return ResponseFormatter::error(new Response(), 'Forbidden: you do not belong to this organization.', 403);
        }

        $permissions = $this->organizations->getMemberPermissions((int) $membership['id']);
        $roles = $this->organizations->getMemberRoles((int) $membership['id']);

        $request = $request
            ->withAttribute('active_organization_id', $activeOrgId)
            ->withAttribute('organization_member', $membership)
            ->withAttribute('tenant_roles', $roles)
            ->withAttribute('tenant_permissions', $permissions);

        return $handler->handle($request);
    }
}
