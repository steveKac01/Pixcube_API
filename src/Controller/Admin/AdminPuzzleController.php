<?php

namespace App\Controller\Admin;

use App\Dto\Puzzle\Admin\AdminPuzzleRequest;
use App\Entity\Category;
use App\Entity\Puzzle;
use App\Mapper\AdminPuzzleMapper;
use App\Repository\CategoryRepository;
use App\Repository\GameSessionRepository;
use App\Repository\PuzzleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Also protected by access_control
#[Route('/api/v1/admin/puzzles')]
#[IsGranted('ROLE_ADMIN')]
final class AdminPuzzleController extends AbstractController
{

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PuzzleRepository $puzzleRepository,
        private readonly CategoryRepository $categoryRepository,
        private readonly GameSessionRepository $gameSessionRepository,
        private readonly AdminPuzzleMapper $mapper
    ) {}

    #[Route('', name: 'app_admin_puzzle_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $puzzles = $this->puzzleRepository->findBy([], ['id' => 'DESC']);

        return $this->json(array_map(fn(Puzzle $puzzle) => $this->mapper->toSummary($puzzle), $puzzles));
    }

    #[Route('/{id}', name: 'app_admin_puzzle_detail', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Puzzle $puzzle): JsonResponse
    {
        $puzzle = $this->puzzleRepository->find($puzzle);

        return $this->json($this->mapper->toDetail($puzzle, $this->gameSessionRepository->count(['puzzle' => $puzzle])));
    }

    #[Route('', name: 'app_admin_puzzle_create', methods: ['POST'])]
    public function create(#[MapRequestPayload] AdminPuzzleRequest $payload): JsonResponse
    {
        $category = $this->findCategory($payload->categoryId);
        $this->assertTutorialStaysUnique($category, null);

        $puzzle = $this->mapper->apply(new Puzzle(), $payload, $category);
        $this->em->persist($puzzle);
        $this->em->flush();

        return $this->json($this->mapper->toDetail($puzzle, 0), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'app_admin_puzzle_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function update(Puzzle $puzzle, #[MapRequestPayload] AdminPuzzleRequest $payload): JsonResponse
    {
        $category = $this->findCategory($payload->categoryId);
        $this->assertTutorialStaysUnique($category, $puzzle);

        // The games already played were built on this solution: it can not change under them
        $gamesCount = $this->gameSessionRepository->count(['puzzle' => $puzzle]);
        if ($gamesCount > 0 && $payload->objectGrid !== $puzzle->getObjectGrid()) {
            throw new ConflictHttpException('This puzzle has game sessions: its grid can not be changed. Create a new puzzle instead.');
        }

        $this->mapper->apply($puzzle, $payload, $category);
        $this->em->flush();

        return $this->json($this->mapper->toDetail($puzzle, $gamesCount));
    }

    #[Route('/{id}', name: 'app_admin_puzzle_delete', methods: ['DELETE'])]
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

    private function findCategory(int $id): Category
    {
        return $this->categoryRepository->find($id)
            ?? throw new UnprocessableEntityHttpException('Unknown category.');
    }

    /** The tutorial category holds exactly one puzzle: the route without id starts "the" tutorial */
    private function assertTutorialStaysUnique(Category $category, ?Puzzle $edited): void
    {
        if (Category::TUTORIAL_SLUG !== $category->getSlug()) {
            return;
        }

        foreach ($this->puzzleRepository->findBy(['category' => $category]) as $other) {
            if ($other !== $edited) {
                throw new ConflictHttpException('The tutorial category can hold only one puzzle.');
            }
        }
    }
}
