<?php

declare(strict_types=1);

namespace App\Transport\Controller\Frontend\Message;

use App\Domain\Entity\Message;
use App\Domain\Message\MessageCreatedMessage;
use App\Domain\Repository\Interfaces\ConversationRepositoryInterface;
use App\Domain\Repository\Interfaces\MessageRepositoryInterface;
use Bro\WorldCoreBundle\Infrastructure\ValueObject\SymfonyUser;
use DateTimeImmutable;
use JsonException;
use OpenApi\Attributes as OA;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Throwable;

/**
 * @package App\Transport\Controller\Frontend\Message
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
#[AsController]
#[OA\Tag(name: 'Chat')]
readonly class CreateMessageController
{
    public function __construct(
        private MessageRepositoryInterface $messageRepository,
        private ConversationRepositoryInterface $conversationRepository,
        private TagAwareCacheInterface $cache,
        private MessageBusInterface $messageBus
    ) {
    }

    /**
     * Add a message to a conversation
     *
     * @throws JsonException
     * @throws Throwable
     */
    #[Route(path: '/v1/platform/conversation/{id}/message', name: 'message_create', methods: [Request::METHOD_POST])]
    public function __invoke(string $id, Request $request, ?SymfonyUser $symfonyUser = null): JsonResponse
    {
        $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $conversation = $this->conversationRepository->findById(Uuid::fromString($id));

        if (!$conversation) {
            return new JsonResponse([
                'error' => 'Conversation not found',
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        if (!isset($data['content']) || !isset($data['role'])) {
            return new JsonResponse([
                'error' => 'content and role are required',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        if (!in_array($data['role'], [Message::ROLE_USER, Message::ROLE_ASSISTANT], true)) {
            return new JsonResponse(['error' => 'Invalid role'], Response::HTTP_BAD_REQUEST);
        }

        $userId = $data['userId'] ?? $symfonyUser?->getId();

        if ($userId === null) {
            return new JsonResponse(['error' => 'userId is required'], Response::HTTP_BAD_REQUEST);
        }

        try {
            Uuid::fromString($userId);
        } catch (Throwable) {
            return new JsonResponse(['error' => 'Invalid userId format'], Response::HTTP_BAD_REQUEST);
        }

        $message = new Message();
        $message->setConversation($conversation);
        $message->setUserId(Uuid::fromString($userId));
        $message->setContent($data['content']);
        $message->setRole($data['role']);
        $message->setMetadata($data['metadata'] ?? null);

        $this->messageRepository->save($message);

        // Update conversation timestamp
        $conversation->setUpdatedAt(new DateTimeImmutable());
        $this->conversationRepository->save($conversation);

        // Invalidate cache
        $this->cache->invalidateTags([
            'conversations',
            'conversation_' . $id,
            'messages',
            'user_conversations_' . $userId,
        ]);

        // Dispatch async message
        $this->messageBus->dispatch(new MessageCreatedMessage(
            $message->getId(),
            $conversation->getId(),
            $userId,
            $message->getContent(),
            $message->getRole()
        ));

        return new JsonResponse($message->toArray(), JsonResponse::HTTP_CREATED);
    }
}
