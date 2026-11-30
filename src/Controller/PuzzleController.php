<?php

namespace App\Controller;

use App\Entity\User;
use App\Mapper\PuzzleResponseMapper;
use App\Repository\PuzzleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class PuzzleController extends AbstractController
{
    #[Route('/api/puzzles', name: 'app_puzzles', methods: ['GET'])]
    public function index(
        #[CurrentUser] ?User $user,
        PuzzleRepository $puzzleRepository,
        PuzzleResponseMapper $mapper,
    ): JsonResponse {

        $puzzles = $puzzleRepository->findAllWithUserSessions($user);
        $response = [];

        foreach ($puzzles as $puzzle) {
            $response[] = $mapper->map($puzzle, $user);
        }

        return new JsonResponse($response);
    }
}
