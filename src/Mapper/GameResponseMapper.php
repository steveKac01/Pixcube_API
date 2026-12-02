<?php

namespace App\Mapper;

use App\Dto\Game\GameResponse;
use App\Entity\GameSession;
use App\Service\ClueGridCalculator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;



/**
 * Turns a game session into the response sent to the front.
 */
final class GameResponseMapper
{
    public function __construct(
        #[Autowire('%app.max_errors%')]
        private readonly int $maxErrors,
        private readonly ClueGridCalculator $clueCalculator,
    ) {}

    public function map(GameSession $game): GameResponse
    {
        $puzzle = $game->getPuzzle();

        return new GameResponse(
            gameId: $game->getId()->toRfc4122(),
            puzzleId: $puzzle->getId(),
            maxErrors: $this->maxErrors,
            status: $game->getStatus(),
            errorsCount: $game->getErrorsCount(),
            clues: $this->clueCalculator->compute($puzzle->getObjectGrid()),
            playerGrid: $game->getPlayerGrid(),
        );
    }
}
