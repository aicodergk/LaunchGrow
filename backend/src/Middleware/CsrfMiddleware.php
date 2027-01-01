<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Support\ResponseFormatter;
use App\Support\SessionManager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

final class CsrfMiddleware implements MiddlewareInterface
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(private readonly SessionManager $session)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (in_array(strtoupper($request->getMethod()), self::SAFE_METHODS, true)) {
            return $handler->handle($request);
        }

        // Signed external webhooks verify authenticity via HMAC header instead of CSRF token
        if (str_ends_with($request->getUri()->getPath(), '/webhooks/razorpay')) {
            return $handler->handle($request);
        }

        $token = $request->getHeaderLine('X-CSRF-Token');
        if (!$this->session->verifyCsrfToken($token)) {
            return ResponseFormatter::error(new Response(), 'Invalid or missing CSRF token.', 419);
        }

        return $handler->handle($request);
    }
}
