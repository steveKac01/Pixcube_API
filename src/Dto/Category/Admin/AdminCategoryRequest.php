<?php

namespace App\Dto\Category\Admin;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Body of the admin routes that create or replace a category.
 */
final readonly class AdminCategoryRequest
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        public string $name = '',

        #[Assert\Length(max: 255)]
        public ?string $description = null,

        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'The slug must look like "my-slug": lowercase letters, digits and dashes.')]
        public string $slug = '',
    ) {
    }
}