<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\AdminRepository;
use App\Support\AuditLogger;
use App\Support\Pagination;
use App\Support\ResponseFormatter;
use App\Validation\Validator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AdminController
{
    public function __construct(
        private readonly AdminRepository $admin,
        private readonly AuditLogger $audit
    ) {
    }

    public function overview(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return ResponseFormatter::json($response, $this->admin->overviewMetrics());
    }

    public function users(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $pagination = Pagination::fromQuery($request->getQueryParams());
        return ResponseFormatter::json(
            $response,
            $this->admin->listUsers($pagination->perPage, $pagination->offset),
            200,
            ['page' => $pagination->page]
        );
    }

    public function organizations(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $pagination = Pagination::fromQuery($request->getQueryParams());
        return ResponseFormatter::json(
            $response,
            $this->admin->listOrganizations($pagination->perPage, $pagination->offset),
            200,
            ['page' => $pagination->page]
        );
    }

    public function moderateLaunch(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'status' => 'required|in:scheduled,live,completed,rejected',
            'moderation_notes' => 'nullable|max:1000',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $launchId = (int) $args['id'];
        $updated = $this->admin->moderateLaunch(
            $launchId,
            (string) $body['status'],
            isset($body['moderation_notes']) ? trim((string) $body['moderation_notes']) : null
        );

        if (!$updated) {
            return ResponseFormatter::error($response, 'Launch not found.', 404);
        }

        $this->audit->log(
            'admin.launch_moderated',
            (int) $authUser['id'],
            null,
            'product_launch',
            $launchId,
            ['status' => $body['status']],
            $request
        );

        return ResponseFormatter::json($response, ['updated' => true, 'status' => $body['status']]);
    }

    public function auditLogs(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $pagination = Pagination::fromQuery($request->getQueryParams());
        return ResponseFormatter::json(
            $response,
            $this->admin->listAuditLogs($pagination->perPage, $pagination->offset),
            200,
            ['page' => $pagination->page]
        );
    }

    public function settings(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return ResponseFormatter::json($response, $this->admin->listSettings());
    }

    public function updateSetting(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, ['setting_value' => 'required']);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $key = (string) $args['key'];
        if (!$this->admin->updateSetting($key, (string) $body['setting_value'], (int) $authUser['id'])) {
            return ResponseFormatter::error($response, 'Setting key not found.', 404);
        }

        $this->audit->log('admin.setting_updated', (int) $authUser['id'], null, 'platform_setting', null, ['key' => $key], $request);
        return ResponseFormatter::json($response, ['updated' => true]);
    }
}
