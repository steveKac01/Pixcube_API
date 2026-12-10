<?php

namespace App\Dto\Puzzle\Admin;

use DateTimeImmutable;

/**
 * A puzzle in the admin list: no grid for better performance
 */
readonly class AdminPuzzleSummary
{
    public function __construct(
        public int $id,
        public string $name,
        public int $difficulty,
        public int $categoryId,
        public string $categorySlug,
        public bool $isPublished,
        public DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $updatedAt,
    ) {}
}
