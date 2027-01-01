<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Support\ResponseFormatter;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class PermissionMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly string $requiredPermission)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $permissions = $request->getAttribute('tenant_permissions');
        if (!is_array($permissions) || !in_array($this->requiredPermission, $permissions, true)) {
            return ResponseFormatter::error(
                new Response(),
                'Forbidden: missing required organization permission.',
                403
            );
        }

        return $handler->handle($request);
    }
}
