<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Entity\Puzzle;
use App\Mapper\AdminPuzzleMapper;
use App\Repository\GameSessionRepository;
use App\Repository\PuzzleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Also protected by access_control
#[Route('/api/admin/puzzles')]
#[IsGranted('ROLE_ADMIN')]
final class AdminPuzzleController extends AbstractController
{

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PuzzleRepository $puzzleRepository,
        private readonly GameSessionRepository $gameSessionRepository,
        private readonly AdminPuzzleMapper $mapper
    ) {}

    #[Route('', name: 'app_admin_puzzle_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $puzzles = $this->puzzleRepository->findBy([], ['id' => 'DESC']);

        return $this->json(array_map(fn(Puzzle $puzzle) => $this->mapper->toSummary($puzzle), $puzzles));
    }

    #[Route('/{id}', name: 'app_admin_puzzle_detail', methods: ['GET'])]
    public function show(Puzzle $puzzle): JsonResponse
    {
        $puzzle = $this->puzzleRepository->find($puzzle);

        return $this->json($this->mapper->toDetail($puzzle, $this->gameSessionRepository->count(['puzzle' => $puzzle])));
    }

    #[Route('/{id}', name: 'app_admin_puzzle_detail', methods: ['DELETE'])]
    public function delete(Puzzle $puzzle): Response
    {
        //Tutorial cant be deleted
        if (Category::TUTORIAL_SLUG === $puzzle->getCategory()->getSlug()) {
            throw new ConflictHttpException('The tutorial can not be deleted.');
        }
        //Session cant be deleted
        if ($this->gameSessionRepository->count(['puzzle' => $puzzle]) > 0) {
            throw new ConflictHttpException('This puzzle has game sessions: unpublish it instead of deleting it.');
        }

        $this->em->remove($puzzle);
        $this->em->flush();
        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}
