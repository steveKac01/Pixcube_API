<?php

namespace App\Tests\Mapper;

use App\Dto\Puzzle\PuzzleResponse;
use App\Dto\Puzzle\PuzzleUserResponse;
use App\Entity\Category;
use App\Entity\GameSession;
use App\Entity\Puzzle;
use App\Entity\User;
use App\Enum\GameStatus;
use App\Mapper\PuzzleResponseMapper;
use Symfony\Component\Uid\Uuid;
use PHPUnit\Framework\TestCase;

class PuzzleResponseMapperTest extends TestCase
{
    public function testMapForGuestReturnsSimplePuzzleInformations(): void
    {
        $category =  (new Category())->setName('Electronic')->setDescription('desc');
        $puzzle =  (new Puzzle())->setDifficulty(1)->setCategory($category);
        $this->setId($puzzle, 1);

        $result = (new PuzzleResponseMapper())->map($puzzle);

        $this->assertInstanceOf(PuzzleResponse::class, $result);
        $this->assertNotInstanceOf(PuzzleUserResponse::class, $result);
        $this->assertEquals($puzzle->getDifficulty(), $result->puzzleId);
        $this->assertSame($category->getName(), $result->categoryName);
        $this->assertSame($category->getDescription(), $result->categoryDescription);
    }

    public function testMapForAuthenticatedUserWithoutSessions(): void
    {
        $user = new User();
        $category =  (new Category())->setName('Electronic')->setDescription('desc');
        $puzzle =  (new Puzzle())->setDifficulty(1)->setCategory($category);
        $this->setId($puzzle, 1);


        $result = (new PuzzleResponseMapper())->map($puzzle, $user);

        $this->assertInstanceOf(PuzzleUserResponse::class, $result);
        $this->assertEquals(1, $result->puzzleId);
        $this->assertEquals($puzzle->getDifficulty(), $result->puzzleId);
        $this->assertSame($category->getName(), $result->categoryName);
        $this->assertSame($category->getDescription(), $result->categoryDescription);
        $this->assertFalse($result->victory);
        $this->assertNull($result->sessionId);
    }

    public function testMapForAuthenticatedUserWithVictoryAndActiveSession(): void
    {
        $user = new User();
        $category =  (new Category())->setName('Electronic')->setDescription('desc');
        $puzzle = (new Puzzle())->setDifficulty(3)->setCategory($category);
        $this->setId($puzzle, 1);

        // Victory status session
        $victorySession = new GameSession();
        $victorySession->setStatus(GameStatus::VICTORY);
        $victorySession->setUser($user);
        $puzzle->addGameSession($victorySession);


        // Is playing status session
        $activeSessionUuid = Uuid::v4();
        $activeSession = new GameSession();
        $activeSession->setStatus(GameStatus::PLAYING);
        $activeSession->setUser($user);
        $this->setId($activeSession, $activeSessionUuid);
        $puzzle->addGameSession($activeSession);

        $result = (new PuzzleResponseMapper())->map($puzzle, $user);

        $this->assertInstanceOf(PuzzleUserResponse::class, $result);
        $this->assertEquals(1, $result->puzzleId);
        $this->assertEquals(3, $result->difficulty);
        $this->assertSame($category->getName(), $result->categoryName);
        $this->assertSame($category->getDescription(), $result->categoryDescription);
        $this->assertTrue($result->victory);
        $this->assertEquals($activeSessionUuid->toString(), $result->sessionId);
    }

    public function testMapForAuthenticatedUserWithGameOverSession(): void
    {
        $user = new User();
        $category = (new Category())->setName('Electronic')->setDescription('desc');
        $puzzle = (new Puzzle())->setDifficulty(1)->setCategory($category);
        $this->setId($puzzle, 1);

        // Game Over status session
        $gameOverSession = new GameSession();
        $gameOverSession->setStatus(GameStatus::GAMEOVER);
        $gameOverSession->setUser($user);
        $puzzle->addGameSession($gameOverSession);

        $result = (new PuzzleResponseMapper())->map($puzzle, $user);

        $this->assertInstanceOf(PuzzleUserResponse::class, $result);
        $this->assertEquals(1, $result->puzzleId);
        $this->assertSame($category->getName(), $result->categoryName);
        $this->assertSame($category->getDescription(), $result->categoryDescription);
        $this->assertFalse($result->victory);
        $this->assertNull($result->sessionId);
    }

    private function setId(object $entity, int|string|Uuid $id): void
    {
        $reflection = new \ReflectionProperty($entity::class, 'id');
        $reflection->setValue($entity, $id);
    }
}
