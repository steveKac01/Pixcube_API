<?php

namespace App\Mapper;

use App\Dto\Category\Admin\AdminCategoryResponse;
use App\Dto\Category\Admin\AdminCategoryRequest;
use App\Entity\Category;

/**
 * Turns the admin request into a category, and a category into the admin response.
 */
final class AdminCategoryMapper
{
    public function apply(Category $category, AdminCategoryRequest $request): Category
    {
        return $category
            ->setName($request->name)
            ->setDescription($request->description)
            ->setSlug($request->slug);
    }

    public function toResponse(Category $category, int $puzzlesCount): AdminCategoryResponse
    {
        return new AdminCategoryResponse(
            id: $category->getId(),
            name: $category->getName(),
            description: $category->getDescription(),
            slug: $category->getSlug(),
            puzzlesCount: $puzzlesCount,
        );
    }
}
