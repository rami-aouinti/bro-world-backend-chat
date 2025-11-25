<?php

declare(strict_types=1);

namespace App\Transport\Controller\Frontend\Message;

use App\Domain\Entity\MessageStatus;
use App\Domain\Enum\MessageStatusType;
use App\Domain\Repository\MessageRepositoryInterface;
use App\Domain\Repository\MessageStatusRepositoryInterface;
use Bro\WorldCoreBundle\Infrastructure\ValueObject\SymfonyUser;
use OpenApi\Attributes as OA;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Throwable;

/**
 * @package App\Transport\Controller\Frontend\Message
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
#[AsController]
#[OA\Tag(name: 'Chat')]
readonly class MarkAsReadController
{
    public function __construct(
        private MessageRepositoryInterface $messageRepository,
        private MessageStatusRepositoryInterface $messageStatusRepository,
        private TagAwareCacheInterface $cache
    ) {
    }

    /**
     * Mark message as read
     *
     * @throws Throwable
     */
    #[Route(path: '/v1/platform/message/{id}/read', name: 'message_mark_as_read', methods: [Request::METHOD_POST])]
    public function __invoke(string $id, SymfonyUser $symfonyUser): JsonResponse
    {
        $message = $this->messageRepository->findById(Uuid::fromString($id));

        if (!$message) {
            return new JsonResponse([
                'error' => 'Message not found',
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        $userId = Uuid::fromString($symfonyUser->getId());

        // Check if status already exists
        $messageStatus = $this->messageStatusRepository->findByMessageAndUser($id, $userId);

        if ($messageStatus) {
            // Update existing status
            $messageStatus->setStatus(MessageStatusType::READ);
            $this->messageStatusRepository->save($messageStatus);
        } else {
            // Create new status
            $messageStatus = new MessageStatus();
            $messageStatus->setMessage($message);
            $messageStatus->setUserId($userId);
            $messageStatus->setStatus(MessageStatusType::READ);
            $this->messageStatusRepository->save($messageStatus);
        }

        // Invalidate cache
        $this->cache->invalidateTags([
            'messages',
            'conversation_' . $message->getConversation()->getId(),
        ]);

        return new JsonResponse([
            'success' => true,
            'status' => $messageStatus->toArray(),
        ]);
    }

    /**
     * Mark all messages in conversation as read
     *
     * @throws Throwable
     */
    #[Route(path: '/v1/platform/conversation/{id}/read-all', name: 'conversation_mark_all_as_read', methods: [Request::METHOD_POST])]
    public function markAllAsRead(string $id, SymfonyUser $symfonyUser): JsonResponse
    {
        $messages = $this->messageRepository->findByConversationId($id);

        if (empty($messages)) {
            return new JsonResponse([
                'error' => 'Conversation not found or has no messages',
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        $userId = Uuid::fromString($symfonyUser->getId());
        $updatedCount = 0;

        foreach ($messages as $message) {
            $messageStatus = $this->messageStatusRepository->findByMessageAndUser($message->getId(), $userId);

            if ($messageStatus) {
                if ($messageStatus->getStatus() !== MessageStatusType::READ) {
                    $messageStatus->setStatus(MessageStatusType::READ);
                    $this->messageStatusRepository->save($messageStatus);
                    $updatedCount++;
                }
            } else {
                $messageStatus = new MessageStatus();
                $messageStatus->setMessage($message);
                $messageStatus->setUserId($userId);
                $messageStatus->setStatus(MessageStatusType::READ);
                $this->messageStatusRepository->save($messageStatus);
                $updatedCount++;
            }
        }

        // Invalidate cache
        $this->cache->invalidateTags([
            'messages',
            'conversation_' . $id,
        ]);

        return new JsonResponse([
            'success' => true,
            'markedAsRead' => $updatedCount,
            'total' => count($messages),
        ]);
    }
}
