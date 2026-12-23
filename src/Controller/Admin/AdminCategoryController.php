<?php

namespace App\Controller\Admin;

use App\Dto\Category\Admin\AdminCategoryRequest;
use App\Dto\Category\Admin\AdminCategoryResponse;
use App\Entity\Category;
use App\Mapper\AdminCategoryMapper;
use App\Repository\CategoryRepository;
use App\Repository\PuzzleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Also protected by access_control
#[Route('/api/v1/admin/categories')]
#[IsGranted('ROLE_ADMIN')]
final class AdminCategoryController extends AbstractController
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly PuzzleRepository $puzzles,
        private readonly EntityManagerInterface $em,
        private readonly AdminCategoryMapper $mapper,
    ) {}

    #[Route('', name: 'app_admin_category_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $categories = $this->categories->findBy([], ['id' => 'ASC']);

        return $this->json(array_map($this->toResponse(...), $categories));
    }

    #[Route('/{id}', name: 'app_admin_category_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Category $category): JsonResponse
    {
        return $this->json($this->toResponse($category));
    }

    #[Route('', name: 'app_admin_category_create', methods: ['POST'])]
    public function create(#[MapRequestPayload] AdminCategoryRequest $payload): JsonResponse
    {
        $this->assertSlugIsFree($payload->slug, null);

        $category = $this->mapper->apply(new Category(), $payload);
        $this->em->persist($category);
        $this->em->flush();

        return $this->json($this->toResponse($category), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'app_admin_category_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function update(Category $category, #[MapRequestPayload] AdminCategoryRequest $payload): JsonResponse
    {
        // The slug of the tutorial is how the API finds it: it never changes
        if (Category::TUTORIAL_SLUG === $category->getSlug() && Category::TUTORIAL_SLUG !== $payload->slug) {
            throw new ConflictHttpException('The slug of the tutorial category can not be changed.');
        }
        $this->assertSlugIsFree($payload->slug, $category);

        $this->mapper->apply($category, $payload);
        $this->em->flush();

        return $this->json($this->toResponse($category));
    }

    #[Route('/{id}', name: 'app_admin_category_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(Category $category): Response
    {
        if (Category::TUTORIAL_SLUG === $category->getSlug()) {
            throw new ConflictHttpException('The tutorial category can not be deleted.');
        }
        if ($this->puzzles->count(['category' => $category]) > 0) {
            throw new ConflictHttpException('This category still has puzzles: move or delete them first.');
        }

        $this->em->remove($category);
        $this->em->flush();

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    private function toResponse(Category $category): AdminCategoryResponse
    {
        return $this->mapper->toResponse($category, $this->puzzles->count(['category' => $category]));
    }

    private function assertSlugIsFree(string $slug, ?Category $edited): void
    {
        $existing = $this->categories->findOneBy(['slug' => $slug]);

        if (null !== $existing && $existing !== $edited) {
            throw new ConflictHttpException('This slug is already used by another category.');
        }
    }
}
