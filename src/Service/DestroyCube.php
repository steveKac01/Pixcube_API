<?php

namespace App\Service;

use App\Enum\MoveResult;
use App\Exception\OutOfBoundCubeException;
use App\Game\MoveOutcome;
use App\Game\CubeState;
use App\Helper\SizeGridCalculator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class DestroyCube
{
    public function __construct(#[Autowire('%app.max_errors%')]
    private readonly int $maxErrors)
    {
    }

    /**
     * Undocumented function
     *
     * @param list<list<list<string|null>>> $solutionGrid grid indexed [x][y][z]: null is an empty cell, a string is a cube color
     * @param  list<list<list<int>>> $playerGrid
     * @param integer $errorsCount
     * @param array{x:int, y:int, z:int} $cubeSelected
     * @return MoveOutcome
     */
    public function compute(array $solutionGrid, array $playerGrid, int $errorsCount,  array $cubeSelected): MoveOutcome
    {
        // Check if the move is not OOB from the solution grid
        $gridSize = (new SizeGridCalculator())->compute($solutionGrid);
        ['x' => $x, 'y' => $y, 'z' => $z] = $cubeSelected;

        if ($x < 0 || $x >= $gridSize['x'] || $y < 0 || $y >= $gridSize['y'] || $z < 0 || $z >= $gridSize['z']) {
            throw new OutOfBoundCubeException('The cube selected is out of bound.');
        }

        // Game destroy cube rules

        //The player destroy an empty cell (good move)
        if (null === $solutionGrid[$x][$y][$z]) {
            $playerGrid[$x][$y][$z] = CubeState::DESTROYED;

            return new MoveOutcome(
                $this->isVictory($solutionGrid, $playerGrid) ?
                    MoveResult::VICTORY : MoveResult::OK,
                $playerGrid,
                $errorsCount
            );
        }

        // The move was already done, return the same moveResult without incrementing errorCount (player not penalized)
        $cell = $playerGrid[$x][$y][$z];
        if ($cell !== CubeState::INTACT) {
            return  new MoveOutcome(
                CubeState::DESTROYED === $cell ?
                    moveResult::OK : MoveResult::ERROR,
                $playerGrid,
                $errorsCount
            );
        }

        // Wrong move of the player, the cube is now locked
        $playerGrid[$x][$y][$z] = CubeState::LOCKED;
        $errorsCount++;
        return new MoveOutcome(
            $errorsCount >= $this->maxErrors ? MoveResult::GAMEOVER : moveResult::ERROR,
            $playerGrid,
            $errorsCount
        );
    }

    /**
     * The player wins when every null cells of the solution grid has been destroyed.
     *
     * @param list<list<list<string|null>>> $solutionGrid grid indexed [x][y][z]: null is an empty cell, a string is a cube color
     * @param  list<list<list<int>>> $playerGrid
     * @return boolean true if player win
     */
    private function isVictory(array $solutionGrid, array $playerGrid): bool
    {
        foreach ($solutionGrid as $x => $slice) {
            foreach ($slice as $y => $row) {
                foreach ($row as $z => $cell) {
                    if (null === $cell && CubeState::DESTROYED !== $playerGrid[$x][$y][$z]) {
                        return false;
                    }
                }
            }
        }

        return true;
    }
}
