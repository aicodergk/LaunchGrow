<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use PDO;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final class AuditLogger
{
    /** @param Closure(): PDO $pdoFactory */
    public function __construct(private readonly Closure $pdoFactory)
    {
    }

    /** @param array<string, mixed> $metadata */
    public function log(
        string $action,
        ?int $actorUserId = null,
        ?int $organizationId = null,
        ?string $entityType = null,
        ?int $entityId = null,
        array $metadata = [],
        ?ServerRequestInterface $request = null
    ): void {
        try {
            $ip = null;
            $ua = null;
            if ($request !== null) {
                $serverParams = $request->getServerParams();
                $ip = isset($serverParams['REMOTE_ADDR']) ? (string) $serverParams['REMOTE_ADDR'] : null;
                $uaHeader = $request->getHeaderLine('User-Agent');
                $ua = $uaHeader !== '' ? mb_substr($uaHeader, 0, 255) : null;
            }

            $stmt = ($this->pdoFactory)()->prepare(
                'INSERT INTO audit_logs
                    (actor_user_id, organization_id, action, entity_type, entity_id, ip_address, user_agent, metadata_json)
                 VALUES
                    (:actor_user_id, :organization_id, :action, :entity_type, :entity_id, :ip_address, :user_agent, :metadata_json)'
            );

            $stmt->execute([
                'actor_user_id' => $actorUserId,
                'organization_id' => $organizationId,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'ip_address' => $ip,
                'user_agent' => $ua,
                'metadata_json' => $metadata !== [] ? json_encode($metadata, JSON_UNESCAPED_SLASHES) : null,
            ]);
        } catch (Throwable) {
            // Audit logging must not break primary request flow
        }
    }
}
