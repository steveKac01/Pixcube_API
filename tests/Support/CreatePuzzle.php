<?php

namespace App\Tests\Support;

use App\Entity\Category;
use App\Entity\Puzzle;
use Doctrine\ORM\EntityManagerInterface;

trait CreatePuzzle
{
    /**
     * Create and persist a puzzle.
     * By default the puzzle is published.
     * If no solution grid is provided, an empty array will be loaded by default.
     *
     * @param string|Category $categorySlug Category slug or existing Category
     * @param array|null $solutionGrid
     * @param EntityManagerInterface|null $em
     * @param bool $isPublished
     */
    protected function createPuzzle(
        string|Category $categorySlug,
        ?array $solutionGrid = null,
        ?EntityManagerInterface $em = null,
        bool $isPublished = true
    ): Puzzle {
        $em ??= static::getContainer()->get(EntityManagerInterface::class);

        if ($categorySlug instanceof Category) {
            $category = $categorySlug;
        } else {
            $category = (new Category())
                ->setName(ucfirst($categorySlug))
                ->setSlug($categorySlug)
                ->setDescription('Puzzle test');

            $em->persist($category);
        }

        $puzzle = (new Puzzle())
            ->setCategory($category)
            ->setDifficulty(1)
            ->setIsPublished($isPublished)
            ->setName('Object name revealed only on victory')
            ->setObjectGrid($solutionGrid ?? self::smallGrid());

        $em->persist($puzzle);
        $em->flush();

        return $puzzle;
    }

    /** @return list<list<list<string|null>>> */
    protected static function smallGrid(): array
    {
        return [[['#ff0000', null], [null, '#00ff00']]];
    }
}
