<?php

declare(strict_types=1);

namespace App\Support;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpException;
use Slim\Psr7\Response;
use Throwable;

final class ErrorHandler
{
    public function __construct(private readonly string $logPath)
    {
    }

    public function __invoke(
        ServerRequestInterface $request,
        Throwable $exception,
        bool $displayErrorDetails,
        bool $logErrors,
        bool $logErrorDetails
    ): ResponseInterface {
        $response = new Response();

        if ($exception instanceof AppException) {
            return ResponseFormatter::error(
                $response,
                $exception->getMessage(),
                $exception->statusCode,
                $exception->errors
            );
        }

        if ($exception instanceof HttpException) {
            $status = $exception->getCode() >= 400 ? $exception->getCode() : 500;
            $message = match ($status) {
                404 => 'Resource not found.',
                405 => 'HTTP method not allowed.',
                default => $exception->getMessage(),
            };
            return ResponseFormatter::error($response, $message, $status);
        }

        if ($logErrors) {
            $this->writeLog($request, $exception);
        }

        // Never expose SQL errors, stack traces, or secrets in API responses
        return ResponseFormatter::error($response, 'An unexpected server error occurred.', 500);
    }

    private function writeLog(ServerRequestInterface $request, Throwable $exception): void
    {
        $dir = dirname($this->logPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }

        $line = sprintf(
            "[%s] %s %s | %s: %s in %s:%d\n",
            gmdate('c'),
            $request->getMethod(),
            $request->getUri()->getPath(),
            $exception::class,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine()
        );

        @file_put_contents($this->logPath, $line, FILE_APPEND | LOCK_EX);
    }
}
