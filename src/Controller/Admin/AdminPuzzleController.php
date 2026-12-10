<?php

namespace App\Controller\Admin;

use App\Entity\Puzzle;
use App\Mapper\AdminPuzzleMapper;
use App\Repository\GameSessionRepository;
use App\Repository\PuzzleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Also protected by access_control
#[Route('/api/admin/puzzles')]
#[IsGranted('ROLE_ADMIN')]
final class AdminPuzzleController extends AbstractController
{

    public function __construct(private readonly PuzzleRepository $puzzleRepository, private readonly  AdminPuzzleMapper $mapper) {}

    #[Route('', name: 'app_admin_puzzle_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $puzzles = $this->puzzleRepository->findBy([], ['id' => 'DESC']);

        return $this->json(array_map(fn(Puzzle $puzzle) => $this->mapper->toSummary($puzzle), $puzzles));
    }

    #[Route('/{id}', name: 'app_admin_puzzle_detail', methods: ['GET'])]
    public function show(Puzzle $puzzle, GameSessionRepository $gameSessionRepository): JsonResponse
    {
        $puzzle = $this->puzzleRepository->find($puzzle);

        return $this->json($this->mapper->toDetail($puzzle, $gameSessionRepository->count(['puzzle' => $puzzle])));
    }
}
