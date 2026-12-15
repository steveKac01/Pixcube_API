<?php

namespace App\Tests\Controller\Admin;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class AdminApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    /** @param array<string, mixed>|null $body */
    protected function api(string $method, string $uri, ?array $body = null, ?string $token = null): void
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if (null !== $token) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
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

    protected function adminToken(): string
    {
        return $this->tokenFor($this->createUser(['ROLE_ADMIN']));
    }

    protected function userToken(): string
    {
        return $this->tokenFor($this->createUser([]));
    }

    /** @param list<string> $roles */
    protected function createUser(array $roles): User
    {
        $user = (new User())
            ->setEmail(uniqid('user_', true).'@test.local')
            ->setPassword('not-used-in-these-tests')
            ->setRoles($roles);
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function tokenFor(User $user): string
    {
        return static::getContainer()->get(JWTTokenManagerInterface::class)->create($user);
    }

}