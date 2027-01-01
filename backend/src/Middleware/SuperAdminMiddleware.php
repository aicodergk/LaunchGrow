<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Support\ResponseFormatter;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

/**
 * Strictly separates Platform Super Admin access from tenant organization roles.
 */
final class SuperAdminMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $authUser = $request->getAttribute('auth_user');
        $isSuperAdmin = is_array($authUser) && ((int) ($authUser['is_super_admin'] ?? 0) === 1);

        if (!$isSuperAdmin) {
            return ResponseFormatter::error(new Response(), 'Forbidden: platform administrator access required.', 403);
        }

        return $handler->handle($request);
    }
}
