<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\CategoryService;
use App\Support\ResponseFormatter;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class CategoryController
{
    public function __construct(private readonly CategoryService $categories)
    {
    }

    public function index(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return ResponseFormatter::json($response, $this->categories->listAll());
    }
}
