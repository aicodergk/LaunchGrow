<?php

declare(strict_types=1);

namespace App\Support;

final class Pagination
{
    public readonly int $page;
    public readonly int $perPage;
    public readonly int $offset;

    public function __construct(int $page, int $perPage, int $maxPerPage = 50)
    {
        $this->page = max(1, $page);
        $this->perPage = max(1, min($perPage, $maxPerPage));
        $this->offset = ($this->page - 1) * $this->perPage;
    }

    /** @param array<string, mixed> $queryParams */
    public static function fromQuery(array $queryParams, int $defaultPerPage = 20): self
    {
        $page = isset($queryParams['page']) ? (int) $queryParams['page'] : 1;
        $perPage = isset($queryParams['per_page']) ? (int) $queryParams['per_page'] : $defaultPerPage;

        return new self($page, $perPage);
    }

    /** @return array<string, int> */
    public function meta(int $total): array
    {
        return [
            'page' => $this->page,
            'per_page' => $this->perPage,
            'total' => $total,
            'total_pages' => (int) max(1, ceil($total / $this->perPage)),
        ];
    }
}
