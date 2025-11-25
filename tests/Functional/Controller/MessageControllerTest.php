<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Domain\Entity\Conversation;
use App\Domain\Entity\Message;
use App\Domain\Repository\Interfaces\ConversationRepositoryInterface;
use App\Domain\Repository\Interfaces\MessageRepositoryInterface;
use Ramsey\Uuid\Uuid;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * @package App\Tests\Functional\Controller
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
class MessageControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private ConversationRepositoryInterface $conversationRepository;
    private MessageRepositoryInterface $messageRepository;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $this->conversationRepository = $container->get(ConversationRepositoryInterface::class);
        $this->messageRepository = $container->get(MessageRepositoryInterface::class);
    }

    public function testCreateMessage(): void
    {
        // Create a test conversation
        $userId = Uuid::uuid4();
        $conversation = new Conversation();
        $conversation->setUserId($userId);
        $conversation->setTitle('Test Conversation');
        $this->conversationRepository->save($conversation);

        $this->client->request(
            'POST',
            '/v1/platform/conversation/' . $conversation->getId() . '/message',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'userId' => $userId->toString(),
                'content' => 'Test message content',
                'role' => Message::ROLE_USER,
                'metadata' => [
                    'test' => 'value',
                ],
            ])
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('id', $response);
        $this->assertArrayHasKey('content', $response);
        $this->assertArrayHasKey('role', $response);
        $this->assertEquals('Test message content', $response['content']);
        $this->assertEquals(Message::ROLE_USER, $response['role']);
    }

    public function testCreateMessageWithInvalidRole(): void
    {
        // Create a test conversation
        $userId = Uuid::uuid4();
        $conversation = new Conversation();
        $conversation->setUserId($userId);
        $conversation->setTitle('Test Conversation');
        $this->conversationRepository->save($conversation);

        $this->client->request(
            'POST',
            '/v1/platform/conversation/' . $conversation->getId() . '/message',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode([
                'userId' => $userId->toString(),
                'content' => 'Test message content',
                'role' => 'invalid_role',
            ])
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    public function testGetConversationMessages(): void
    {
        // Create a test conversation with messages
        $userId = Uuid::uuid4();
        $conversation = new Conversation();
        $conversation->setUserId($userId);
        $conversation->setTitle('Test Conversation');
        $this->conversationRepository->save($conversation);

        // Create messages
        for ($i = 0; $i < 5; $i++) {
            $message = new Message();
            $message->setConversation($conversation);
            $message->setUserId($userId);
            $message->setContent('Test message ' . $i);
            $message->setRole($i % 2 === 0 ? Message::ROLE_USER : Message::ROLE_ASSISTANT);
            $this->messageRepository->save($message);
        }

        $this->client->request(
            'GET',
            '/private/conversation/' . $conversation->getId() . '/messages'
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('messages', $response);
        $this->assertArrayHasKey('total', $response);
        $this->assertCount(5, $response['messages']);
        $this->assertEquals(5, $response['total']);
    }

    public function testGetMessagesWithPagination(): void
    {
        // Create a test conversation with many messages
        $userId = Uuid::uuid4();
        $conversation = new Conversation();
        $conversation->setUserId($userId);
        $conversation->setTitle('Test Conversation');
        $this->conversationRepository->save($conversation);

        // Create 20 messages
        for ($i = 0; $i < 20; $i++) {
            $message = new Message();
            $message->setConversation($conversation);
            $message->setUserId($userId);
            $message->setContent('Test message ' . $i);
            $message->setRole(Message::ROLE_USER);
            $this->messageRepository->save($message);
        }

        $this->client->request(
            'GET',
            '/private/conversation/' . $conversation->getId() . '/messages?page=1&limit=10'
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('messages', $response);
        $this->assertArrayHasKey('total', $response);
        $this->assertCount(10, $response['messages']);
        $this->assertEquals(20, $response['total']);
    }
}
