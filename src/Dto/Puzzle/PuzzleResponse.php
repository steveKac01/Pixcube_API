<?php

namespace App\Dto\Puzzle;

class PuzzleResponse
{
    public function __construct(
        public int $puzzleId,
        public int $difficulty,
        public string $categoryName,
        public string $categoryDescription,
    ) {}
}
