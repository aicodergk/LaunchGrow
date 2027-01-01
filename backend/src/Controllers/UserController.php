<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Support\Pagination;
use App\Support\ResponseFormatter;
use App\Validation\Validator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class UserController
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    public function updateProfile(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'name' => 'nullable|min:2|max:120',
            'headline' => 'nullable|max:160',
            'bio' => 'nullable|max:2000',
            'location' => 'nullable|max:120',
            'website_url' => 'nullable|url|max:500',
            'avatar_url' => 'nullable|url|max:500',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $userId = (int) $authUser['id'];
        $this->users->updateProfile($userId, $body);

        return ResponseFormatter::json($response, $this->users->findActiveById($userId));
    }

    public function makerProfile(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $maker = $this->users->findMakerByUsername((string) $args['username']);
        if ($maker === null) {
            return ResponseFormatter::error($response, 'Maker profile not found.', 404);
        }

        return ResponseFormatter::json($response, $maker);
    }

    public function bookmarks(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $pagination = Pagination::fromQuery($request->getQueryParams());
        $items = $this->users->listBookmarks((int) $authUser['id'], $pagination->perPage, $pagination->offset);

        return ResponseFormatter::json($response, $items, 200, ['page' => $pagination->page]);
    }

    public function toggleBookmark(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'entity_type' => 'required|in:product,launch,discussion,deal',
            'entity_id' => 'required|int',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $bookmarked = $this->users->toggleBookmark(
            (int) $authUser['id'],
            (string) $body['entity_type'],
            (int) $body['entity_id']
        );

        return ResponseFormatter::json($response, ['bookmarked' => $bookmarked]);
    }

    public function notifications(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        return ResponseFormatter::json($response, $this->users->listNotifications((int) $authUser['id']));
    }

    public function markNotificationRead(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        $updated = $this->users->markNotificationRead((int) $authUser['id'], (int) $args['id']);

        if (!$updated) {
            return ResponseFormatter::error($response, 'Notification not found.', 404);
        }

        return ResponseFormatter::json($response, ['read' => true]);
    }
}
