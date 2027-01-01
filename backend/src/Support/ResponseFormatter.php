<?php

declare(strict_types=1);

namespace App\Support;

use Psr\Http\Message\ResponseInterface;

final class ResponseFormatter
{
    public static function json(
        ResponseInterface $response,
        mixed $data,
        int $status = 200,
        ?array $meta = null
    ): ResponseInterface {
        $payload = [
            'success' => $status >= 200 && $status < 300,
            'data' => $data,
        ];

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        $response->getBody()->write((string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }

    /** @param array<string, string> $errors */
    public static function error(
        ResponseInterface $response,
        string $message,
        int $status = 400,
        array $errors = []
    ): ResponseInterface {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        $response->getBody()->write((string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}
