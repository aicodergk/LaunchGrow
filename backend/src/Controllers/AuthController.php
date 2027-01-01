<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuthService;
use App\Support\ResponseFormatter;
use App\Support\SessionManager;
use App\Validation\Validator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AuthController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly SessionManager $session
    ) {
    }

    public function csrf(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return ResponseFormatter::json($response, [
            'csrf_token' => $this->session->getCsrfToken(),
        ]);
    }

    public function register(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'name' => 'required|min:2|max:120',
            'email' => 'required|email|max:190',
            'password' => 'required|min:8|max:128',
            'organization_name' => 'nullable|min:2|max:150',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $result = $this->auth->register($body, $request);
        return ResponseFormatter::json($response, $result, 201);
    }

    public function login(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $body = (array) ($request->getParsedBody() ?? []);
        $errors = Validator::validate($body, [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($errors !== []) {
            return ResponseFormatter::error($response, 'Validation failed.', 422, $errors);
        }

        $result = $this->auth->login((string) $body['email'], (string) $body['password'], $request);
        return ResponseFormatter::json($response, $result);
    }

    public function logout(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $userId = $this->session->getUserId();
        $this->auth->logout($userId, $request);

        return ResponseFormatter::json($response, ['logged_out' => true]);
    }

    public function me(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authUser = (array) $request->getAttribute('auth_user');
        return ResponseFormatter::json($response, $this->auth->me((int) $authUser['id']));
    }
}
