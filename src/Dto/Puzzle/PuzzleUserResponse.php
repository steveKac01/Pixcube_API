<?php

namespace App\Dto\Puzzle;

class PuzzleUserResponse extends PuzzleResponse
{
    public function __construct(
        public int $puzzleId,
        public int $difficulty,
        public string $categoryName,
        public string $categoryDescription,
        public bool $victory = false,
        public ?string $sessionId = null,
    ) {
        parent::__construct($puzzleId, $difficulty, $categoryName, $categoryDescription);
    }
}
