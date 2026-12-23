<?php

namespace App\Tests\Controller\Admin;

use App\Entity\Category;
use App\Tests\Support\CreatePuzzle;
use PHPUnit\Framework\Attributes\DataProvider;

class AdminCategoryControllerTest extends AdminApiTestCase
{
    use CreatePuzzle;

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function adminRoutes(): iterable
    {
        yield 'list' => ['GET', '/api/v1/admin/categories'];
        yield 'show' => ['GET', '/api/v1/admin/categories/1'];
        yield 'create' => ['POST', '/api/v1/admin/categories'];
        yield 'update' => ['PUT', '/api/v1/admin/categories/1'];
        yield 'delete' => ['DELETE', '/api/v1/admin/categories/1'];
    }

    // ---------- Access ----------

    #[DataProvider('adminRoutes')]
    public function testAGuestIsRefused(string $method, string $uri): void
    {
        $this->api($method, $uri, []);

        $this->assertResponseStatusCodeSame(401);
    }

    #[DataProvider('adminRoutes')]
    public function testAPlainUserIsRefused(string $method, string $uri): void
    {
        $this->api($method, $uri, [], $this->userToken());

        $this->assertResponseStatusCodeSame(403);
    }

    public function testARefusedUserCreatesNothing(): void
    {
        $before = $this->em->getRepository(Category::class)->count([]);

        $this->api('POST', '/api/v1/admin/categories', $this->validPayload(), $this->userToken());

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame($before, $this->em->getRepository(Category::class)->count([]));
    }

    // ---------- List and show ----------

    public function testTheListShowsEachCategoryWithItsPuzzlesCount(): void
    {
        $empty = $this->createCategory();
        $withPuzzles = $this->createCategory();

        $this->createPuzzle($withPuzzles);
        $this->createPuzzle($withPuzzles);

        $this->api('GET', '/api/v1/admin/categories', null, $this->adminToken());

        $this->assertResponseStatusCodeSame(200);

        $byId = array_column($this->responseData(), null, 'id');

        $this->assertSame(0, $byId[$empty->getId()]['puzzlesCount']);
        $this->assertSame(2, $byId[$withPuzzles->getId()]['puzzlesCount']);
    }

    public function testShowReturnsTheCategory(): void
    {
        $category = $this->createCategory('show-me');

        $this->api('GET', '/api/v1/admin/categories/'.$category->getId(), null, $this->adminToken());

        $this->assertResponseStatusCodeSame(200);

        $data = $this->responseData();

        $this->assertSame('show-me', $data['slug']);
        $this->assertSame(0, $data['puzzlesCount']);
    }

    public function testShowAnUnknownCategoryIs404(): void
    {
        $this->api('GET', '/api/v1/admin/categories/999999', null, $this->adminToken());

        $this->assertResponseStatusCodeSame(404);
    }

    // ---------- Create ----------

    public function testCreateStoresTheCategory(): void
    {
        $slug = uniqid('animals-');

        $this->api('POST', '/api/v1/admin/categories', $this->validPayload(['slug' => $slug]), $this->adminToken());

        $this->assertResponseStatusCodeSame(201);

        $data = $this->responseData();

        $this->assertSame(0, $data['puzzlesCount']);

        $stored = $this->em->getRepository(Category::class)->find($data['id']);

        $this->assertNotNull($stored);
        $this->assertSame($slug, $stored->getSlug());
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidOverrides(): iterable
    {
        yield 'empty name' => [['name' => '']];
        yield 'name too long' => [['name' => str_repeat('a', 101)]];
        yield 'description too long' => [['description' => str_repeat('a', 256)]];
        yield 'empty slug' => [['slug' => '']];
        yield 'slug too long' => [['slug' => str_repeat('a', 101)]];
        yield 'slug with a space and a capital' => [['slug' => 'Mon Slug']];
        yield 'slug with an underscore' => [['slug' => 'mon_slug']];
        yield 'slug starting with a dash' => [['slug' => '-a']];
        yield 'slug ending with a dash' => [['slug' => 'a-']];
        yield 'slug with an accent' => [['slug' => 'animé']];
    }

    /**
     * @param array<string, mixed> $override
     */
    #[DataProvider('invalidOverrides')]
    public function testCreateRefusesAnInvalidBodyAndStoresNothing(array $override): void
    {
        $before = $this->em->getRepository(Category::class)->count([]);

        $this->api('POST', '/api/v1/admin/categories', $this->validPayload($override), $this->adminToken());

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame($before, $this->em->getRepository(Category::class)->count([]));
    }

    public function testCreateRefusesASlugAlreadyUsed(): void
    {
        $existing = $this->createCategory('already-used');
        $before = $this->em->getRepository(Category::class)->count([]);

        $this->api('POST', '/api/v1/admin/categories', $this->validPayload(['slug' => 'already-used']), $this->adminToken());

        $this->assertResponseStatusCodeSame(409);
        $this->assertSame($before, $this->em->getRepository(Category::class)->count([]));
        $this->assertNotNull($this->em->getRepository(Category::class)->find($existing->getId()));
    }

    // ---------- Update ----------

    public function testUpdateChangesTheFields(): void
    {
        $category = $this->createCategory('before');
        $slug = uniqid('after-');

        $this->api('PUT', '/api/v1/admin/categories/'.$category->getId(), $this->validPayload([
            'name' => 'New name',
            'description' => 'New description',
            'slug' => $slug,
        ]), $this->adminToken());

        $this->assertResponseStatusCodeSame(200);

        $stored = $this->em->getRepository(Category::class)->find($category->getId());

        $this->assertSame('New name', $stored->getName());
        $this->assertSame('New description', $stored->getDescription());
        $this->assertSame($slug, $stored->getSlug());
    }

    public function testUpdateKeepingItsOwnSlugIsNotAConflict(): void
    {
        $category = $this->createCategory('keep-me');

        $this->api('PUT', '/api/v1/admin/categories/'.$category->getId(), $this->validPayload([
            'name' => 'Only the name changes',
            'slug' => 'keep-me',
        ]), $this->adminToken());

        $this->assertResponseStatusCodeSame(200);

        $this->assertSame(
            'Only the name changes',
            $this->em->getRepository(Category::class)->find($category->getId())->getName(),
        );
    }

    public function testUpdateRefusesTheSlugOfAnotherCategory(): void
    {
        $this->createCategory('taken');
        $category = $this->createCategory('mine');

        $this->api('PUT', '/api/v1/admin/categories/'.$category->getId(), $this->validPayload(['slug' => 'taken']), $this->adminToken());

        $this->assertResponseStatusCodeSame(409);

        $this->assertSame(
            'mine',
            $this->em->getRepository(Category::class)->find($category->getId())->getSlug(),
        );
    }

    public function testUpdateAnInvalidBodyChangesNothing(): void
    {
        $category = $this->createCategory('stays');
        $name = $category->getName();

        $this->api('PUT', '/api/v1/admin/categories/'.$category->getId(), $this->validPayload([
            'name' => 'Changed',
            'slug' => 'Not A Slug',
        ]), $this->adminToken());

        $this->assertResponseStatusCodeSame(422);

        $stored = $this->em->getRepository(Category::class)->find($category->getId());

        $this->assertSame($name, $stored->getName());
        $this->assertSame('stays', $stored->getSlug());
    }

    public function testTheSlugOfTheTutorialCategoryCanNotChange(): void
    {
        $tutorial = $this->tutorialCategory();

        $this->api('PUT', '/api/v1/admin/categories/'.$tutorial->getId(), $this->validPayload([
            'slug' => 'not-the-tutorial-anymore',
        ]), $this->adminToken());

        $this->assertResponseStatusCodeSame(409);

        $this->assertSame(
            Category::TUTORIAL_SLUG,
            $this->em->getRepository(Category::class)->find($tutorial->getId())->getSlug(),
        );
    }

    public function testTheNameOfTheTutorialCategoryCanChangeWhenItsSlugStays(): void
    {
        $tutorial = $this->tutorialCategory();
        $originalName = $tutorial->getName();

        $this->api('PUT', '/api/v1/admin/categories/'.$tutorial->getId(), $this->validPayload([
            'name' => 'Tutoriel',
            'slug' => Category::TUTORIAL_SLUG,
        ]), $this->adminToken());

        $this->assertResponseStatusCodeSame(200);

        $this->assertSame(
            'Tutoriel',
            $this->em->getRepository(Category::class)->find($tutorial->getId())->getName(),
        );

        $this->assertNotSame($originalName, 'Tutoriel');
    }

    public function testUpdateAnUnknownCategoryIs404(): void
    {
        $this->api('PUT', '/api/v1/admin/categories/999999', $this->validPayload(), $this->adminToken());

        $this->assertResponseStatusCodeSame(404);
    }

    // ---------- Delete ----------

    public function testDeleteRemovesAnEmptyCategory(): void
    {
        $category = $this->createCategory();
        $id = $category->getId();

        $this->api('DELETE', '/api/v1/admin/categories/'.$id, null, $this->adminToken());

        $this->assertResponseStatusCodeSame(204);
        $this->assertNull($this->em->getRepository(Category::class)->find($id));
    }

    public function testDeleteRefusesACategoryThatHasPuzzles(): void
    {
        $category = $this->createCategory();
        $this->createPuzzle($category);
        $id = $category->getId();

        $this->api('DELETE', '/api/v1/admin/categories/'.$id, null, $this->adminToken());

        $this->assertResponseStatusCodeSame(409);
        $this->assertNotNull($this->em->getRepository(Category::class)->find($id));
    }

    public function testDeleteRefusesTheTutorialCategory(): void
    {
        $tutorial = $this->tutorialCategory();
        $id = $tutorial->getId();

        $this->api('DELETE', '/api/v1/admin/categories/'.$id, null, $this->adminToken());

        $this->assertResponseStatusCodeSame(409);
        $this->assertNotNull($this->em->getRepository(Category::class)->find($id));
    }

    public function testDeleteAnUnknownCategoryIs404(): void
    {
        $this->api('DELETE', '/api/v1/admin/categories/999999', null, $this->adminToken());

        $this->assertResponseStatusCodeSame(404);
    }

    // ---------- Helpers ----------

    private function createCategory(?string $slug = null): Category
    {
        $slug ??= uniqid('category-');

        $category = (new Category())
            ->setName(ucfirst($slug))
            ->setSlug($slug)
            ->setDescription('Category test');

        $this->em->persist($category);
        $this->em->flush();

        return $category;
    }

    private function tutorialCategory(): Category
    {
        return $this->em->getRepository(Category::class)->findOneBy([
            'slug' => Category::TUTORIAL_SLUG,
        ]) ?? $this->createCategory(Category::TUTORIAL_SLUG);
    }

    /**
     * @param array<string, mixed> $override
     *
     * @return array<string, mixed>
     */
    private function validPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'A valid category',
            'description' => 'A description',
            'slug' => uniqid('valid-'),
        ], $override);
    }
}
