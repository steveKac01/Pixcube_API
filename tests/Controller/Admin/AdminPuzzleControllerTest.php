<?php

namespace App\Tests\Controller\Admin;

use App\Entity\Category;
use App\Entity\Puzzle;
use App\Tests\Support\CreateGameSession;
use App\Tests\Support\CreatePuzzle;
use PHPUnit\Framework\Attributes\DataProvider;

class AdminPuzzleControllerTest extends AdminApiTestCase
{
    use CreatePuzzle;
    use CreateGameSession;

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function adminRoutes(): iterable
    {
        yield 'list' => ['GET', '/api/v1/admin/puzzles'];
        yield 'show' => ['GET', '/api/v1/admin/puzzles/1'];
        yield 'create' => ['POST', '/api/v1/admin/puzzles'];
        yield 'update' => ['PUT', '/api/v1/admin/puzzles/1'];
        yield 'delete' => ['DELETE', '/api/v1/admin/puzzles/1'];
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
        $category = $this->createPuzzle('refused-user-category')->getCategory();
        $before = $this->em->getRepository(Puzzle::class)->count([]);

        $this->api('POST', '/api/v1/admin/puzzles', $this->validPayload($category), $this->userToken());

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame($before, $this->em->getRepository(Puzzle::class)->count([]));
    }

    // ---------- List and show ----------

    public function testTheListContainsPublishedAndUnpublishedPuzzlesWithoutTheGrid(): void
    {
        $published = $this->createPuzzle('list-category', isPublished: true);
        $hidden = $this->createPuzzle($published->getCategory(), isPublished: false);

        $this->api('GET', '/api/v1/admin/puzzles', null, $this->adminToken());

        $this->assertResponseStatusCodeSame(200);

        $byId = array_column($this->responseData(), null, 'id');

        $this->assertArrayHasKey($published->getId(), $byId);
        $this->assertArrayHasKey($hidden->getId(), $byId);

        foreach ($byId as $item) {
            $this->assertArrayNotHasKey('objectGrid', $item);
        }
    }

    public function testShowReturnsTheGridAndTheGamesCount(): void
    {
        $puzzle = $this->createPuzzle('show-category');

        $this->createGameSession(
            $puzzle,
            $this->em,
            playerGrid: [[[1, 1], [1, 1]]],
        );

        $this->api('GET', '/api/v1/admin/puzzles/' . $puzzle->getId(), null, $this->adminToken());

        $this->assertResponseStatusCodeSame(200);

        $data = $this->responseData();

        $this->assertSame(self::smallGrid(), $data['objectGrid']);
        $this->assertSame(1, $data['gamesCount']);
        $this->assertSame($puzzle->getName(), $data['name']);
    }

    public function testShowAnUnknownPuzzleIs404(): void
    {
        $this->api('GET', '/api/v1/admin/puzzles/999999', null, $this->adminToken());

        $this->assertResponseStatusCodeSame(404);
    }

    // ---------- Create ----------

    public function testCreateStoresAnUnpublishedPuzzleAndReturnsItWithItsGrid(): void
    {
        $category = $this->createPuzzle('create-category')->getCategory();

        $this->api('POST', '/api/v1/admin/puzzles', $this->validPayload($category), $this->adminToken());

        $this->assertResponseStatusCodeSame(201);

        $data = $this->responseData();

        $this->assertSame(self::smallGrid(), $data['objectGrid']);
        $this->assertSame(0, $data['gamesCount']);

        $stored = $this->em->getRepository(Puzzle::class)->find($data['id']);

        $this->assertNotNull($stored);
        $this->assertFalse($stored->isPublished());
        $this->assertSame($category->getId(), $stored->getCategory()->getId());
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidOverrides(): iterable
    {
        yield 'empty name' => [['name' => '']];
        yield 'name too long' => [['name' => str_repeat('a', 101)]];
        yield 'difficulty 0' => [['difficulty' => 0]];
        yield 'difficulty 11' => [['difficulty' => 11]];
        yield 'difficulty is not a number' => [['difficulty' => 'hard']];
        yield 'unknown category' => [['categoryId' => 999999]];
        yield 'category 0' => [['categoryId' => 0]];
        yield 'empty grid' => [['objectGrid' => []]];
        yield 'grid with an invalid color' => [['objectGrid' => [[['red']]]]];
        yield 'grid with no cube' => [['objectGrid' => [[[null, null]]]]];
        yield 'grid with rows of different lengths' => [['objectGrid' => [[['#ff0000', null], ['#ff0000']]]]];
    }

    /**
     * @param array<string, mixed> $override
     */
    #[DataProvider('invalidOverrides')]
    public function testCreateRefusesAnInvalidBodyAndStoresNothing(array $override): void
    {
        $category = $this->createPuzzle('invalid-payload-category')->getCategory();
        $payload = array_merge($this->validPayload($category), $override);
        $before = $this->em->getRepository(Puzzle::class)->count([]);

        $this->api('POST', '/api/v1/admin/puzzles', $payload, $this->adminToken());

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame($before, $this->em->getRepository(Puzzle::class)->count([]));
    }

    public function testCreateRefusesASecondPuzzleInTheTutorialCategory(): void
    {
        $tutorial = $this->tutorialCategory();

        if (0 === $this->em->getRepository(Puzzle::class)->count(['category' => $tutorial])) {
            $this->createPuzzle($tutorial);
        }

        $before = $this->em->getRepository(Puzzle::class)->count([]);

        $this->api('POST', '/api/v1/admin/puzzles', $this->validPayload($tutorial), $this->adminToken());

        $this->assertResponseStatusCodeSame(409);
        $this->assertSame($before, $this->em->getRepository(Puzzle::class)->count([]));
    }

    // ---------- Update ----------

    public function testUpdateChangesTheFieldsAndPublishesThePuzzle(): void
    {
        $puzzle = $this->createPuzzle('update-source-category');
        $otherCategory = $this->createPuzzle('update-target-category')->getCategory();

        $payload = array_merge($this->validPayload($otherCategory), [
            'name' => 'Renamed',
            'difficulty' => 8,
            'isPublished' => true,
        ]);

        $this->api('PUT', '/api/v1/admin/puzzles/' . $puzzle->getId(), $payload, $this->adminToken());

        $this->assertResponseStatusCodeSame(200);

        $stored = $this->em->getRepository(Puzzle::class)->find($puzzle->getId());

        $this->assertSame('Renamed', $stored->getName());
        $this->assertSame(8, $stored->getDifficulty());
        $this->assertTrue($stored->isPublished());
        $this->assertSame($otherCategory->getId(), $stored->getCategory()->getId());
        $this->assertNotNull($stored->getUpdatedAt());
    }

    public function testUpdateCanChangeTheGridOfAPuzzleWithoutGames(): void
    {
        $puzzle = $this->createPuzzle('grid-update-category');
        $newGrid = [[['#0000ff', '#0000ff']]];

        $payload = array_merge($this->validPayload($puzzle->getCategory()), [
            'objectGrid' => $newGrid,
        ]);

        $this->api('PUT', '/api/v1/admin/puzzles/' . $puzzle->getId(), $payload, $this->adminToken());

        $this->assertResponseStatusCodeSame(200);

        $this->assertSame(
            $newGrid,
            $this->em->getRepository(Puzzle::class)->find($puzzle->getId())->getObjectGrid(),
        );
    }

    public function testUpdateRefusesToChangeTheGridOfAPuzzleWithGames(): void
    {
        $puzzle = $this->createPuzzle('grid-with-games-category');

        $this->createGameSession(
            $puzzle,
            $this->em,
            playerGrid: [[[1, 1], [1, 1]]],
        );

        $payload = array_merge($this->validPayload($puzzle->getCategory()), [
            'objectGrid' => [[['#0000ff', '#0000ff']]],
        ]);

        $this->api('PUT', '/api/v1/admin/puzzles/' . $puzzle->getId(), $payload, $this->adminToken());

        $this->assertResponseStatusCodeSame(409);

        $this->assertSame(
            self::smallGrid(),
            $this->em->getRepository(Puzzle::class)->find($puzzle->getId())->getObjectGrid(),
        );
    }

    public function testUpdateKeepingTheSameGridIsAllowedWhenThePuzzleHasGames(): void
    {
        $puzzle = $this->createPuzzle('same-grid-category');

        $this->createGameSession(
            $puzzle,
            $this->em,
            playerGrid: [[[1, 1], [1, 1]]],
        );

        $payload = array_merge($this->validPayload($puzzle->getCategory()), [
            'name' => 'Same grid, new name',
            'isPublished' => true,
        ]);

        $this->api('PUT', '/api/v1/admin/puzzles/' . $puzzle->getId(), $payload, $this->adminToken());

        $this->assertResponseStatusCodeSame(200);

        $this->assertSame(
            'Same grid, new name',
            $this->em->getRepository(Puzzle::class)->find($puzzle->getId())->getName(),
        );
    }

    public function testUpdateRefusesToMoveAnotherPuzzleIntoTheTutorialCategory(): void
    {
        $tutorial = $this->tutorialCategory();

        if (0 === $this->em->getRepository(Puzzle::class)->count(['category' => $tutorial])) {
            $this->createPuzzle($tutorial);
        }

        $puzzle = $this->createPuzzle('move-source-category');
        $categoryBefore = $puzzle->getCategory();

        $this->api('PUT', '/api/v1/admin/puzzles/' . $puzzle->getId(), $this->validPayload($tutorial), $this->adminToken());

        $this->assertResponseStatusCodeSame(409);

        $this->assertSame(
            $categoryBefore->getId(),
            $this->em->getRepository(Puzzle::class)->find($puzzle->getId())->getCategory()->getId(),
        );
    }

    public function testUpdateAnInvalidBodyChangesNothing(): void
    {
        $puzzle = $this->createPuzzle('invalid-update-category');
        $name = $puzzle->getName();

        $payload = array_merge($this->validPayload($puzzle->getCategory()), [
            'name' => 'Changed',
            'difficulty' => 99,
        ]);

        $this->api('PUT', '/api/v1/admin/puzzles/' . $puzzle->getId(), $payload, $this->adminToken());

        $this->assertResponseStatusCodeSame(422);

        $this->assertSame(
            $name,
            $this->em->getRepository(Puzzle::class)->find($puzzle->getId())->getName(),
        );
    }

    public function testUpdateAnUnknownPuzzleIs404(): void
    {
        $category = $this->createPuzzle('unknown-update-category')->getCategory();

        $this->api('PUT', '/api/v1/admin/puzzles/999999', $this->validPayload($category), $this->adminToken());

        $this->assertResponseStatusCodeSame(404);
    }

    // ---------- Delete ----------

    public function testDeleteRemovesAPuzzleWithoutGames(): void
    {
        $puzzle = $this->createPuzzle('delete-category');
        $id = $puzzle->getId();

        $this->api('DELETE', '/api/v1/admin/puzzles/' . $id, null, $this->adminToken());

        $this->assertResponseStatusCodeSame(204);
        $this->assertNull($this->em->getRepository(Puzzle::class)->find($id));
    }

    public function testDeleteRefusesAPuzzleThatHasGames(): void
    {
        $puzzle = $this->createPuzzle('delete-with-games-category');

        $this->createGameSession(
            $puzzle,
            $this->em,
            playerGrid: [[[1, 1], [1, 1]]],
        );

        $id = $puzzle->getId();

        $this->api('DELETE', '/api/v1/admin/puzzles/' . $id, null, $this->adminToken());

        $this->assertResponseStatusCodeSame(409);
        $this->assertNotNull($this->em->getRepository(Puzzle::class)->find($id));
    }

    public function testDeleteRefusesTheTutorialPuzzle(): void
    {
        $tutorial = $this->tutorialCategory();

        $puzzle = $this->em->getRepository(Puzzle::class)->findOneBy(['category' => $tutorial])
            ?? $this->createPuzzle($tutorial);

        $id = $puzzle->getId();

        $this->api('DELETE', '/api/v1/admin/puzzles/' . $id, null, $this->adminToken());

        $this->assertResponseStatusCodeSame(409);
        $this->assertNotNull($this->em->getRepository(Puzzle::class)->find($id));
    }

    public function testDeleteAnUnknownPuzzleIs404(): void
    {
        $this->api('DELETE', '/api/v1/admin/puzzles/999999', null, $this->adminToken());

        $this->assertResponseStatusCodeSame(404);
    }

    // ---------- Helpers ----------

    /**
     * @param array<string, mixed> $override
     *
     * @return array<string, mixed>
     */
    private function validPayload(Category $category, array $override = []): array
    {
        return array_merge([
            'name' => 'A valid puzzle',
            'categoryId' => $category->getId(),
            'difficulty' => 4,
            'objectGrid' => self::smallGrid(),
            'isPublished' => false,
        ], $override);
    }

    private function tutorialCategory(): Category
    {
        return $this->em->getRepository(Category::class)->findOneBy([
            'slug' => Category::TUTORIAL_SLUG,
        ]) ?? $this->createPuzzle(Category::TUTORIAL_SLUG)->getCategory();
    }
}
