<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\OrganizationRepository;
use App\Repositories\UserRepository;
use App\Support\AppException;
use App\Support\AuditLogger;
use App\Support\SessionManager;
use App\Support\Slugger;
use Psr\Http\Message\ServerRequestInterface;

final class OrganizationService
{
    public function __construct(
        private readonly OrganizationRepository $organizations,
        private readonly UserRepository $users,
        private readonly SessionManager $session,
        private readonly AuditLogger $audit
    ) {
    }

    public function listForUser(int $userId): array
    {
        return $this->organizations->listForUser($userId);
    }

    public function create(int $userId, array $input, ServerRequestInterface $request): array
    {
        $orgId = $this->organizations->createWithOwner($userId, [
            'name' => trim((string) $input['name']),
            'slug' => Slugger::make((string) $input['name'], true),
            'description' => isset($input['description']) ? trim((string) $input['description']) : null,
            'website_url' => isset($input['website_url']) ? trim((string) $input['website_url']) : null,
        ]);

        // Automatically switch session to the newly created org after verified creation
        $this->session->setActiveOrganizationId($orgId);
        $this->session->regenerate();
        $this->audit->log('org.created', $userId, $orgId, 'organization', $orgId, [], $request);

        return $this->organizations->findById($orgId) ?? ['id' => $orgId];
    }

    /**
     * Switches the user's active organization in server-side session ONLY after
     * confirming an active membership row exists in organization_members.
     */
    public function switchActive(int $userId, int $requestedOrgId, ServerRequestInterface $request): array
    {
        $membership = $this->organizations->findActiveMembership($requestedOrgId, $userId);
        if ($membership === null) {
            $this->audit->log(
                'org.switch_denied',
                $userId,
                $requestedOrgId,
                'organization',
                $requestedOrgId,
                [],
                $request
            );
            throw new AppException('Forbidden: you do not have access to that organization.', 403);
        }

        $this->session->setActiveOrganizationId($requestedOrgId);
        $this->session->regenerate();
        $this->audit->log('org.switched', $userId, $requestedOrgId, 'organization', $requestedOrgId, [], $request);

        return [
            'organization' => $this->organizations->findById($requestedOrgId),
            'roles' => $this->organizations->getMemberRoles((int) $membership['id']),
            'permissions' => $this->organizations->getMemberPermissions((int) $membership['id']),
        ];
    }

    public function addMemberByEmail(
        int $orgId,
        int $actorUserId,
        string $email,
        string $roleSlug,
        ServerRequestInterface $request
    ): int {
        $targetUser = $this->users->findByEmail(strtolower(trim($email)));
        if ($targetUser === null) {
            throw new AppException('No active user account found for that email.', 404);
        }

        $roleId = $this->organizations->findTenantRoleIdBySlug($roleSlug);
        if ($roleId === null) {
            throw new AppException('Invalid tenant role.', 422);
        }

        $memberId = $this->organizations->addMember($orgId, (int) $targetUser['id'], $roleId, $actorUserId);
        $this->audit->log(
            'org.member_added',
            $actorUserId,
            $orgId,
            'organization_member',
            $memberId,
            ['role' => $roleSlug, 'member_email' => $email],
            $request
        );

        return $memberId;
    }

    public function updateMemberRole(
        int $orgId,
        int $actorUserId,
        int $memberId,
        string $roleSlug,
        ServerRequestInterface $request
    ): void {
        $roleId = $this->organizations->findTenantRoleIdBySlug($roleSlug);
        if ($roleId === null) {
            throw new AppException('Invalid tenant role.', 422);
        }

        if (!$this->organizations->updateMemberRole($orgId, $memberId, $roleId)) {
            throw new AppException('Organization member not found.', 404);
        }

        $this->audit->log(
            'org.member_role_updated',
            $actorUserId,
            $orgId,
            'organization_member',
            $memberId,
            ['role' => $roleSlug],
            $request
        );
    }
}
