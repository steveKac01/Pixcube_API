<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Enum\GameStatus;
use App\Tests\Support\CreateGameSession;
use App\Tests\Support\CreatePuzzle;
use App\Tests\Support\CreateUser;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PuzzleControllerTest extends WebTestCase
{
    use CreateUser, CreatePuzzle, CreateGameSession;
    private KernelBrowser $client;
    private EntityManagerInterface $em;


    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    private function request(?User $user = null): void
    {
        $headers = $user ? ['HTTP_AUTHORIZATION' => 'Bearer ' . $this->createToken($user)] : [];
        $this->client->jsonRequest('GET', '/api/v1/puzzles', server: $headers);
    }

    private function jsonResponse(): array
    {
        return json_decode($this->client->getResponse()->getContent(), true);
    }

    public function testOnlyMethodGETWorks(): void
    {

        $this->client->request('POST', '/api/v1/puzzles');

        $this->assertResponseStatusCodeSame('405');
    }

    public function testGetPuzzlesAsGuest(): void
    {
        $puzzle =  $this->createPuzzle('test', [], $this->em, true);
        $this->request();

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');
        $rawData = $this->client->getResponse()->getContent();
        $data = $this->jsonResponse();

        $this->assertIsArray($data);
        $this->assertEquals(1, \count($data));
        // No puzzle leak
        $this->assertArrayNotHasKey('name', $data[0]);
        $this->assertArrayNotHasKey('objectGrid', $data[0]);
        $this->assertStringNotContainsString($puzzle->getName(), $rawData);
        $this->assertStringNotContainsString('#', $rawData); // the solution is the only place with hex colors

    }

    public function testControllerDoesntReturnTutorialPuzzle(): void
    {

        $this->createPuzzle('tutorial', [], $this->em, true);

        $this->request();
        $data = $this->jsonResponse();

        $this->assertEquals(0, count($data));
    }

    public function testControllerDoesntReturnPuzzleNotPublished(): void
    {

        $this->createPuzzle('test', [], $this->em, true);
        $this->createPuzzle('not published', [], $this->em, false);

        $this->request();
        $data = $this->jsonResponse();

        $this->assertEquals(1, count($data));
    }

    public function testGetPuzzlesAsAuthenticatedUser(): void
    {
        $user = $this->createUser('test@email.fr');
        $puzzle = $this->createPuzzle('test', [], $this->em, true);
        $this->createGameSession($puzzle, $this->em, user: $user);
        $this->em->clear();

        $this->request($user);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');

        $rawData = $this->client->getResponse()->getContent();
        $data = $this->jsonResponse();

        $this->assertIsArray($data);
        $this->assertEquals(1, count($data));
        $this->assertArrayNotHasKey('name', $data[0]);
        $this->assertArrayHasKey('objectGrid', $data[0]);

        // No puzzle leak
        $this->assertNull($data[0]['objectGrid']);
        $this->assertArrayHasKey('sessionId', $data[0]);
        $this->assertStringNotContainsString($puzzle->getName(), $rawData);
        $this->assertStringNotContainsString('#', $rawData); // the solution is the only place with hex colors
    }

    public function testGetPuzzlesAsAuthenticatedUserReturnsVictorySessionAndIdSession(): void
    {
        $user = $this->createUser('test@email.fr');
        $puzzle_playing = $this->createPuzzle('test', [], $this->em, true);
        $session = $this->createGameSession($puzzle_playing, $this->em, user: $user, status: GameStatus::PLAYING);
        $puzzle_victory = $this->createPuzzle('test_2', [], $this->em, true);
        $this->createGameSession($puzzle_victory, $this->em, user: $user, status: GameStatus::VICTORY);
        $puzzle_lost = $this->createPuzzle('test_3', [], $this->em, true);
        $this->createGameSession($puzzle_lost, $this->em, user: $user, status: GameStatus::GAMEOVER);
        $this->em->clear();

        $this->request($user);
        $data = $this->jsonResponse();

        $this->assertEquals(3, count($data));
        $this->assertNull($data[0]['objectGrid']);
        $this->assertSame($puzzle_victory->getObjectGrid(), $data[1]['objectGrid']);
        $this->assertNull($data[2]['objectGrid']);
        $this->assertSame($session->getId()->toString(), $data[0]['sessionId']);
        $this->assertNull($data[1]['sessionId']);
        $this->assertNull($data[2]['sessionId']);
    }

    public function testRateLimiterForGuest(): void
    {
        $this->request();
        $this->assertResponseIsSuccessful();

        $this->request();
        $this->assertResponseIsSuccessful();

        $this->request();
        $this->assertResponseStatusCodeSame(429);
    }

    public function testRateLimiterForUser(): void
    {
        $user = $this->createUser('test@email.fr');

        $this->request($user);
        $this->assertResponseIsSuccessful();

        $this->request($user);
        $this->assertResponseIsSuccessful();

        $this->request($user);
        $this->assertResponseStatusCodeSame(429);
    }

    public function testUserAndGuestDoesNotShareSameQuotaRateLimiter(): void
    {
        $user = $this->createUser('test@email.fr');

        $this->request();
        $this->assertResponseIsSuccessful();

        $this->request($user);
        $this->assertResponseIsSuccessful();

        $this->request();
        $this->assertResponseIsSuccessful();

        $this->request($user);
        $this->assertResponseIsSuccessful();

        $this->request();
        $this->assertResponseStatusCodeSame(429);

        $this->request($user);
        $this->assertResponseStatusCodeSame(429);
    }

    private function createToken(User $user)
    {
        $jwtManager = static::getContainer()->get(JWTTokenManagerInterface::class);

        return $jwtManager->create($user);
    }
}
