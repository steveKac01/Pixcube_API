<?php

namespace App\Controller;

use App\Entity\User;
use App\Mapper\PuzzleResponseMapper;
use App\Repository\PuzzleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\RateLimit;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\ExpressionLanguage\Expression;

final class PuzzleController extends AbstractController
{
    #[Route('/api/v1/puzzles', name: 'app_puzzles', methods: ['GET'])]
    #[RateLimit(
        'puzzle_list',
        key: new Expression('request.getClientIp()'),
        if: new Expression('!is_authenticated()'),
    )]
    #[RateLimit(
        'puzzle_list',
        key: new Expression('current_user().getUserIdentifier()'),
        if: new Expression('is_authenticated()'),
    )]
    public function index(
        #[CurrentUser] ?User $user,
        PuzzleRepository $puzzleRepository,
        PuzzleResponseMapper $mapper,
    ): JsonResponse {

        $puzzles = $puzzleRepository->findAllButTutorialWithUserSessions($user);
        $response = [];

        foreach ($puzzles as $puzzle) {
            $response[] = $mapper->map($puzzle, $user);
        }

        return new JsonResponse($response);
    }
}
