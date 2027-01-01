<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\LaunchService;
use App\Support\Pagination;
use App\Support\ResponseFormatter;
use App\Validation\Validator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class LaunchController
{
    public function __construct(private readonly LaunchService $launches)
    {
    }

    public function index(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $params = $request->getQueryParams();
        $pagination = Pagination::fromQuery($params);
        $status = isset($params['status']) ? (string) $params['status'] : null;
        $items = $this->launches->listPublic($status, $pagination->perPage, $pagination->offset);

        return ResponseFormatter::json($response, $items, 200, ['page' => $pagination->page]);
    }

    public function rankings(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $period = (string) ($args['period'] ?? 'daily');
        return ResponseFormatter::json($response, $this->launches->rankings($period), 200, ['period' => $period]);
    }

    public function store(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $orgId = (int) $request->getAttribute('active_organization_id');
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'product_id' => 'required|int',
            'title' => 'nullable|min:2|max:160',
            'launch_date' => 'required|date',
            'launch_option' => 'nullable|in:free_waitlist,fast_track,skip_the_line,relaunch',
            'launch_notes' => 'nullable|max:5000',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $launchId = $this->launches->createForOrg($orgId, (int) $authUser['id'], $body, $request);
        return ResponseFormatter::json($response, ['id' => $launchId, 'status' => 'pending_review'], 201);
    }

    public function toggleVote(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $result = $this->launches->toggleVote((int) $args['id'], (int) $authUser['id'], $request);

        return ResponseFormatter::json($response, $result);
    }
}
