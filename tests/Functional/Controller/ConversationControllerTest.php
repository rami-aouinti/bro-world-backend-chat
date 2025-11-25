<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Domain\Entity\Conversation;
use App\Domain\Repository\Interfaces\ConversationRepositoryInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * @package App\Tests\Functional\Controller
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
class ConversationControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private ConversationRepositoryInterface $conversationRepository;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $this->conversationRepository = $container->get(ConversationRepositoryInterface::class);
    }

    public function testCreateConversation(): void
    {
        $userId = Uuid::uuid4()->toString();

        $this->client->request(
            'POST',
            '/v1/platform/conversation',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'userId' => $userId,
                'title' => 'Test Conversation',
            ])
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('id', $response);
        $this->assertArrayHasKey('userId', $response);
        $this->assertArrayHasKey('title', $response);
        $this->assertEquals('Test Conversation', $response['title']);
        $this->assertEquals($userId, $response['userId']);
    }

    public function testListConversations(): void
    {
        // Create a test conversation first
        $userId = Uuid::uuid4();
        $conversation = new Conversation();
        $conversation->setUserId($userId);
        $conversation->setTitle('Test Conversation List');
        $this->conversationRepository->save($conversation);

        $this->client->request(
            'GET',
            '/v1/platform/conversation?userId=' . $userId->toString()
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('conversations', $response);
        $this->assertArrayHasKey('total', $response);
        $this->assertArrayHasKey('page', $response);
        $this->assertIsArray($response['conversations']);
        $this->assertGreaterThan(0, $response['total']);
    }

    public function testGetConversationById(): void
    {
        // Create a test conversation
        $userId = Uuid::uuid4();
        $conversation = new Conversation();
        $conversation->setUserId($userId);
        $conversation->setTitle('Test Get Conversation');
        $this->conversationRepository->save($conversation);

        $this->client->request(
            'GET',
            '/private/conversation/' . $conversation->getId()
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('id', $response);
        $this->assertArrayHasKey('title', $response);
        $this->assertEquals($conversation->getId(), $response['id']);
        $this->assertEquals('Test Get Conversation', $response['title']);
    }

    public function testGetNonExistentConversation(): void
    {
        $fakeId = Uuid::uuid4()->toString();

        $this->client->request(
            'GET',
            '/private/conversation/' . $fakeId
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testDeleteConversation(): void
    {
        // Create a test conversation
        $userId = Uuid::uuid4();
        $conversation = new Conversation();
        $conversation->setUserId($userId);
        $conversation->setTitle('Test Delete Conversation');
        $this->conversationRepository->save($conversation);

        $conversationId = $conversation->getId();

        $this->client->request(
            'DELETE',
            '/api/conversations/' . $conversationId
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);

        // Verify the conversation is deleted
        $deletedConversation = $this->conversationRepository->findById(Uuid::fromString($conversationId));
        $this->assertNull($deletedConversation);
    }

    public function testUpdateConversation(): void
    {
        // Create a test conversation
        $userId = Uuid::uuid4();
        $conversation = new Conversation();
        $conversation->setUserId($userId);
        $conversation->setTitle('Original Title');
        $this->conversationRepository->save($conversation);

        $this->client->request(
            'PATCH',
            '/api/conversations/' . $conversation->getId(),
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'title' => 'Updated Title',
            ])
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('title', $response);
        $this->assertEquals('Updated Title', $response['title']);
    }
}
