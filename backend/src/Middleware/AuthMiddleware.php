<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Repositories\UserRepository;
use App\Support\ResponseFormatter;
use App\Support\SessionManager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly SessionManager $session,
        private readonly UserRepository $users
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $userId = $this->session->getUserId();
        if ($userId === null) {
            return ResponseFormatter::error(new Response(), 'Authentication required.', 401);
        }

        $user = $this->users->findActiveById($userId);
        if ($user === null) {
            $this->session->destroy();
            return ResponseFormatter::error(new Response(), 'Session is no longer valid.', 401);
        }

        $request = $request->withAttribute('auth_user', $user);

        return $handler->handle($request);
    }
}
