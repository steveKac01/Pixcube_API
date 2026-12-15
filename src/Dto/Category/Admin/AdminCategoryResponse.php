<?php

namespace App\Dto\Category\Admin;

/**
 * A category as the admin routes send it.
 */
final readonly class AdminCategoryResponse
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $description,
        public string $slug,
        public int $puzzlesCount,
    ) {
    }
}