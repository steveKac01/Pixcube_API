<?php

namespace App\Dto\Puzzle\Admin;

use DateTimeImmutable;

/**
 * A puzzle with its solution. Only the admin routes send it.
 */
final readonly class AdminPuzzleDetail extends AdminPuzzleSummary
{
    /**
     * @param list<list<list<string|null>>> $objectGrid
     * @param int $gamesCount number of games already played on it (the grid can not change when it is not 0)
     */
    public function __construct(
        int $id,
        string $name,
        int $difficulty,
        int $categoryId,
        string $categorySlug,
        bool $isPublished,
        DateTimeImmutable $createdAt,
        ?DateTimeImmutable $updatedAt,
        public array $objectGrid,
        public int $gamesCount,
    ) {
        parent::__construct($id, $name, $difficulty, $categoryId, $categorySlug, $isPublished, $createdAt, $updatedAt);
    }
}
