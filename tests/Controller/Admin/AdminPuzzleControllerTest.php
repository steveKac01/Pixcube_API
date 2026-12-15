<?php

namespace App\Tests\Controller\Admin;

use App\Entity\Category;
use App\Entity\Puzzle;
use App\Tests\Support\CreateUser;
use App\Tests\Support\CreatePuzzle;
use PHPUnit\Framework\Attributes\DataProvider;
use App\Tests\Support\CreateGameSession;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

class AdminPuzzleControllerTest extends WebTestCase
{
    use CreateUser, CreatePuzzle, CreateGameSession;
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function adminRoutes(): iterable
    {
        yield 'list' => ['GET', '/api/admin/puzzles'];
        yield 'show' => ['GET', '/api/admin/puzzles/1'];
        yield 'create' => ['POST', '/api/admin/puzzles'];
        yield 'update' => ['PUT', '/api/admin/puzzles/1'];
        yield 'delete' => ['DELETE', '/api/admin/puzzles/1'];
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
        $user = $this->createUser();
        $token = $this->createToken($user);

        $this->api($method, $uri, [], $token);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testARefusedUserCreatesNothing(): void
    {
        $user = $this->createUser();
        $token = $this->createToken($user);

        $category = $this->createPuzzle('refused-user-category')->getCategory();

        $before = $this->em->getRepository(Puzzle::class)->count([]);

        $this->api('POST', '/api/admin/puzzles', [
            'name' => 'A valid puzzle',
            'categoryId' => $category->getId(),
            'difficulty' => 4,
            'objectGrid' => self::smallGrid(),
            'isPublished' => false,
        ], $token);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame($before, $this->em->getRepository(Puzzle::class)->count([]));
    }

    // ---------- List and show ----------

    public function testTheListContainsPublishedAndUnpublishedPuzzlesWithoutTheGrid(): void
    {
        $published = $this->createPuzzle('list-category', isPublished: true);
        $hidden = $this->createPuzzle($published->getCategory(), isPublished: false);

        $this->api('GET', '/api/admin/puzzles', null, $this->getAdminToken());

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
            playerGrid: [[[1, 1], [1, 1]]]
        );

        $this->api('GET', '/api/admin/puzzles/' . $puzzle->getId(), null, $this->getAdminToken());

        $this->assertResponseStatusCodeSame(200);

        $data = $this->responseData();

        $this->assertSame(self::smallGrid(), $data['objectGrid']);
        $this->assertSame(1, $data['gamesCount']);
        $this->assertSame($puzzle->getName(), $data['name']);
    }

    public function testShowAnUnknownPuzzleIs404(): void
    {
        $this->api('GET', '/api/admin/puzzles/999999', null, $this->getAdminToken());

        $this->assertResponseStatusCodeSame(404);
    }

    // ---------- Create ----------

    public function testCreateStoresAnUnpublishedPuzzleAndReturnsItWithItsGrid(): void
    {
        $category = $this->createPuzzle('create-category')->getCategory();

        $this->api('POST', '/api/admin/puzzles', [
            'name' => 'A valid puzzle',
            'categoryId' => $category->getId(),
            'difficulty' => 4,
            'objectGrid' => self::smallGrid(),
            'isPublished' => false,
        ], $this->getAdminToken());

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

        $payload = array_merge([
            'name' => 'A valid puzzle',
            'categoryId' => $category->getId(),
            'difficulty' => 4,
            'objectGrid' => self::smallGrid(),
            'isPublished' => false,
        ], $override);

        $before = $this->em->getRepository(Puzzle::class)->count([]);

        $this->api('POST', '/api/admin/puzzles', $payload, $this->getAdminToken());

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame($before, $this->em->getRepository(Puzzle::class)->count([]));
    }

    public function testCreateRefusesASecondPuzzleInTheTutorialCategory(): void
    {
        $tutorial = $this->createPuzzle(Category::TUTORIAL_SLUG)->getCategory();

        // Makes sure the tutorial already has its puzzle
        if (0 === $this->em->getRepository(Puzzle::class)->count(['category' => $tutorial])) {
            $this->createPuzzle($tutorial);
        }

        $before = $this->em->getRepository(Puzzle::class)->count([]);

        $this->api('POST', '/api/admin/puzzles', [
            'name' => 'A valid puzzle',
            'categoryId' => $tutorial->getId(),
            'difficulty' => 4,
            'objectGrid' => self::smallGrid(),
            'isPublished' => false,
        ], $this->getAdminToken());

        $this->assertResponseStatusCodeSame(409);
        $this->assertSame($before, $this->em->getRepository(Puzzle::class)->count([]));
    }

    // ---------- Update ----------

    public function testUpdateChangesTheFieldsAndPublishesThePuzzle(): void
    {
        $puzzle = $this->createPuzzle('update-source-category');
        $otherCategory = $this->createPuzzle('update-target-category')->getCategory();

        $payload = [
            'name' => 'Renamed',
            'categoryId' => $otherCategory->getId(),
            'difficulty' => 8,
            'objectGrid' => self::smallGrid(),
            'isPublished' => true,
        ];

        $this->api('PUT', '/api/admin/puzzles/' . $puzzle->getId(), $payload, $this->getAdminToken());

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

        $payload = [
            'name' => $puzzle->getName(),
            'categoryId' => $puzzle->getCategory()->getId(),
            'difficulty' => $puzzle->getDifficulty(),
            'objectGrid' => $newGrid,
            'isPublished' => $puzzle->isPublished(),
        ];

        $this->api('PUT', '/api/admin/puzzles/' . $puzzle->getId(), $payload, $this->getAdminToken());

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(
            $newGrid,
            $this->em->getRepository(Puzzle::class)->find($puzzle->getId())->getObjectGrid()
        );
    }

    public function testUpdateRefusesToChangeTheGridOfAPuzzleWithGames(): void
    {
        $puzzle = $this->createPuzzle('grid-with-games-category');
        $this->createGameSession(
            $puzzle,
            $this->em,
            playerGrid: [[[1, 1], [1, 1]]]
        );

        $payload = [
            'name' => $puzzle->getName(),
            'categoryId' => $puzzle->getCategory()->getId(),
            'difficulty' => $puzzle->getDifficulty(),
            'objectGrid' => [[['#0000ff', '#0000ff']]],
            'isPublished' => $puzzle->isPublished(),
        ];

        $this->api('PUT', '/api/admin/puzzles/' . $puzzle->getId(), $payload, $this->getAdminToken());

        $this->assertResponseStatusCodeSame(409);
        $this->assertSame(
            self::smallGrid(),
            $this->em->getRepository(Puzzle::class)->find($puzzle->getId())->getObjectGrid()
        );
    }

    public function testUpdateKeepingTheSameGridIsAllowedWhenThePuzzleHasGames(): void
    {
        $puzzle = $this->createPuzzle('same-grid-category');
        $this->createGameSession(
            $puzzle,
            $this->em,
            playerGrid: [[[1, 1], [1, 1]]]
        );

        $payload = [
            'name' => 'Same grid, new name',
            'categoryId' => $puzzle->getCategory()->getId(),
            'difficulty' => $puzzle->getDifficulty(),
            'objectGrid' => self::smallGrid(),
            'isPublished' => true,
        ];

        $this->api('PUT', '/api/admin/puzzles/' . $puzzle->getId(), $payload, $this->getAdminToken());

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(
            'Same grid, new name',
            $this->em->getRepository(Puzzle::class)->find($puzzle->getId())->getName()
        );
    }

    public function testUpdateRefusesToMoveAnotherPuzzleIntoTheTutorialCategory(): void
    {
        $tutorial = $this->createPuzzle(Category::TUTORIAL_SLUG)->getCategory();

        if (0 === $this->em->getRepository(Puzzle::class)->count(['category' => $tutorial])) {
            $this->createPuzzle($tutorial);
        }

        $puzzle = $this->createPuzzle('move-source-category');
        $categoryBefore = $puzzle->getCategory();

        $this->api('PUT', '/api/admin/puzzles/' . $puzzle->getId(), [
            'name' => $puzzle->getName(),
            'categoryId' => $tutorial->getId(),
            'difficulty' => $puzzle->getDifficulty(),
            'objectGrid' => self::smallGrid(),
            'isPublished' => $puzzle->isPublished(),
        ], $this->getAdminToken());

        $this->assertResponseStatusCodeSame(409);
        $this->assertSame(
            $categoryBefore->getId(),
            $this->em->getRepository(Puzzle::class)->find($puzzle->getId())->getCategory()->getId()
        );
    }

    public function testUpdateAnInvalidBodyChangesNothing(): void
    {
        $puzzle = $this->createPuzzle('invalid-update-category');
        $name = $puzzle->getName();

        $payload = [
            'name' => 'Changed',
            'categoryId' => $puzzle->getCategory()->getId(),
            'difficulty' => 99,
            'objectGrid' => self::smallGrid(),
            'isPublished' => $puzzle->isPublished(),
        ];

        $this->api('PUT', '/api/admin/puzzles/' . $puzzle->getId(), $payload, $this->getAdminToken());

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(
            $name,
            $this->em->getRepository(Puzzle::class)->find($puzzle->getId())->getName()
        );
    }

    public function testUpdateAnUnknownPuzzleIs404(): void
    {
        $category = $this->createPuzzle('unknown-update-category')->getCategory();

        $this->api('PUT', '/api/admin/puzzles/999999', [
            'name' => 'A valid puzzle',
            'categoryId' => $category->getId(),
            'difficulty' => 4,
            'objectGrid' => self::smallGrid(),
            'isPublished' => false,
        ], $this->getAdminToken());

        $this->assertResponseStatusCodeSame(404);
    }

    // ---------- Delete ----------

    public function testDeleteRemovesAPuzzleWithoutGames(): void
    {
        $puzzle = $this->createPuzzle('delete-category');
        $id = $puzzle->getId();

        $this->api('DELETE', '/api/admin/puzzles/' . $id, null, $this->getAdminToken());

        $this->assertResponseStatusCodeSame(204);
        $this->assertNull($this->em->getRepository(Puzzle::class)->find($id));
    }

    public function testDeleteRefusesAPuzzleThatHasGames(): void
    {
        $puzzle = $this->createPuzzle('delete-with-games-category');
        $this->createGameSession(
            $puzzle,
            $this->em,
            playerGrid: [[[1, 1], [1, 1]]]
        );
        $id = $puzzle->getId();

        $this->api('DELETE', '/api/admin/puzzles/' . $id, null, $this->getAdminToken());

        $this->assertResponseStatusCodeSame(409);
        $this->assertNotNull($this->em->getRepository(Puzzle::class)->find($id));
    }

    public function testDeleteRefusesTheTutorialPuzzle(): void
    {
        $tutorial = $this->createPuzzle(Category::TUTORIAL_SLUG)->getCategory();

        $puzzle = $this->em->getRepository(Puzzle::class)->findOneBy(['category' => $tutorial])
            ?? $this->createPuzzle($tutorial);

        $id = $puzzle->getId();

        $this->api('DELETE', '/api/admin/puzzles/' . $id, null, $this->getAdminToken());

        $this->assertResponseStatusCodeSame(409);
        $this->assertNotNull($this->em->getRepository(Puzzle::class)->find($id));
    }

    public function testDeleteAnUnknownPuzzleIs404(): void
    {
        $this->api('DELETE', '/api/admin/puzzles/999999', null, $this->getAdminToken());

        $this->assertResponseStatusCodeSame(404);
    }

    private function getAdminToken(): string
    {
        $user = $this->createUser(roles: ['ROLE_ADMIN']);

        return $this->createToken($user);
    }

    /** @param array<string, mixed>|null $body */
    protected function api(string $method, string $uri, ?array $body = null, ?string $token = null): void
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if (null !== $token) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
        }

        $this->client->request($method, $uri, server: $server, content: null === $body ? null : json_encode($body, \JSON_THROW_ON_ERROR));
        // What the next assertions read from the database must come from the database, not from memory
        $this->em->clear();
    }

    /** @return array<string, mixed>|list<array<string, mixed>> */
    protected function responseData(): array
    {
        return json_decode($this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
