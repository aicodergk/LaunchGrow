<?php

declare(strict_types=1);

namespace App\Support;

final class Slugger
{
    public static function make(string $value, bool $withSuffix = false): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $value), '-'));
        if ($slug === '') {
            $slug = 'item';
        }

        if ($withSuffix) {
            $slug .= '-' . bin2hex(random_bytes(3));
        }

        return $slug;
    }
}
