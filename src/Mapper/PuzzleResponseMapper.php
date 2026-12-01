<?php

namespace App\Mapper;

use App\Dto\Puzzle\PuzzleResponse;
use App\Dto\Puzzle\PuzzleUserResponse;
use App\Entity\Puzzle;
use App\Entity\User;
use App\Enum\GameStatus;

/**
 * Turns a puzzle into a Puzzle response
 * If user logged, turns a puzzle into a PuzzleUserResponse (more infos added)
 */
final class PuzzleResponseMapper
{
    public function map(Puzzle $puzzle, ?User $user = null): PuzzleResponse
    {
        if (!$user) {
            return new PuzzleResponse(
                $puzzle->getId(),
                $puzzle->getDifficulty(),
                $puzzle->getCategory()->getName(),
                $puzzle->getCategory()->getDescription(),
            );
        }

        $victory = false;
        $activeSession = null;

        // Check user gameSession
        foreach ($puzzle->getGameSessions() as $session) {
            if (GameStatus::VICTORY === $session->getStatus()) {
                $victory = true;
            }
            if (GameStatus::PLAYING === $session->getStatus()) {
                $activeSession = $session->getId();
            }
        }

        return new PuzzleUserResponse(
            $puzzle->getId(),
            $puzzle->getDifficulty(),
            $puzzle->getCategory()->getName(),
            $puzzle->getCategory()->getDescription(),
            $victory,
            $activeSession,
        );
    }
}
