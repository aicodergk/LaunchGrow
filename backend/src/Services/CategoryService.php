<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\CategoryRepository;

final class CategoryService
{
    public function __construct(private readonly CategoryRepository $categories)
    {
    }

    public function listAll(): array
    {
        return $this->categories->all();
    }
}
