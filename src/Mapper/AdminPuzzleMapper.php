<?php

namespace App\Mapper;

use App\Dto\Puzzle\Admin\AdminPuzzleDetail;
use App\Dto\Puzzle\Admin\AdminPuzzleRequest;
use App\Dto\Puzzle\Admin\AdminPuzzleSummary;
use App\Entity\Category;
use App\Entity\Puzzle;

/**
 * Turns the admin request into a puzzle, and a puzzle into the admin responses.
 */
class AdminPuzzleMapper
{
    public function apply(Puzzle $puzzle, AdminPuzzleRequest $request, Category $category): Puzzle
    {
        return $puzzle
            ->setName($request->name)
            ->setDifficulty($request->difficulty)
            ->setCategory($category)
            ->setObjectGrid($request->objectGrid)
            ->setIsPublished($request->isPublished);
    }

    public function toSummary(Puzzle $puzzle): AdminPuzzleSummary
    {
        return new AdminPuzzleSummary(
            id: $puzzle->getId(),
            name: $puzzle->getName(),
            difficulty: $puzzle->getDifficulty(),
            categoryId: $puzzle->getCategory()->getId(),
            categorySlug: $puzzle->getCategory()->getSlug(),
            isPublished: $puzzle->isPublished(),
            createdAt: $puzzle->getCreatedAt(),
            updatedAt: $puzzle->getUpdatedAt()
        );
    }

    public function toDetail(Puzzle $puzzle, int $gamesCount): AdminPuzzleDetail
    {
        return new AdminPuzzleDetail(
            id: $puzzle->getId(),
            name: $puzzle->getName(),
            difficulty: $puzzle->getDifficulty(),
            categoryId: $puzzle->getCategory()->getId(),
            categorySlug: $puzzle->getCategory()->getSlug(),
            isPublished: $puzzle->isPublished(),
            createdAt: $puzzle->getCreatedAt(),
            updatedAt: $puzzle->getUpdatedAt(),
            objectGrid: $puzzle->getObjectGrid(),
            gamesCount: $gamesCount,
        );
    }
}
