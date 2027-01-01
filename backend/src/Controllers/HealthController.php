<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Support\ResponseFormatter;
use Closure;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final class HealthController
{
    /**
     * @param array<string, mixed> $appConfig
     * @param (Closure(): PDO)|null $pdoFactory
     */
    public function __construct(
        private readonly array $appConfig,
        private readonly ?Closure $pdoFactory = null
    ) {
    }

    public function status(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $dbStatus = 'unchecked';
        $dbLatencyMs = null;
        $healthy = true;

        if ($this->pdoFactory !== null) {
            $start = hrtime(true);
            try {
                ($this->pdoFactory)()->query('SELECT 1');
                $dbStatus = 'ok';
                $dbLatencyMs = round((hrtime(true) - $start) / 1_000_000, 2);
            } catch (Throwable) {
                $dbStatus = 'error';
                $healthy = false;
            }
        }

        $payload = [
            'service' => $this->appConfig['name'],
            'status' => $healthy ? 'ok' : 'degraded',
            'environment' => $this->appConfig['env'],
            'php_version' => PHP_VERSION,
            'database' => [
                'status' => $dbStatus,
                'latency_ms' => $dbLatencyMs,
            ],
            'timestamp' => gmdate('c'),
        ];

        return ResponseFormatter::json($response, $payload, $healthy ? 200 : 503);
    }
}
