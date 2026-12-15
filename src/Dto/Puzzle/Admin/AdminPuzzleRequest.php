<?php

namespace App\Dto\Puzzle\Admin;

use App\Validator\ObjectGrid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Create or replace a puzzle (admin only)
 */
final readonly class AdminPuzzleRequest
{
    /**
     * @param list<list<list<string|null>>> $objectGrid the solution, indexed [x][y][z]
     */
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        public string $name = '',

        #[Assert\Positive]
        public int $categoryId = 0,

        #[Assert\Range(min: 1, max: 10)]
        public int $difficulty = 0,

        #[ObjectGrid]
        public array $objectGrid = [],

        public bool $isPublished = false,
    ) {}
}
