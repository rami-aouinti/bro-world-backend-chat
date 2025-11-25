<?php

declare(strict_types=1);

namespace App\Transport\Controller\Frontend\Message;

use App\Domain\Entity\Reaction;
use App\Domain\Repository\MessageRepositoryInterface;
use App\Domain\Repository\ReactionRepositoryInterface;
use Bro\WorldCoreBundle\Infrastructure\ValueObject\SymfonyUser;
use JsonException;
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
readonly class ReactionController
{
    public function __construct(
        private MessageRepositoryInterface $messageRepository,
        private ReactionRepositoryInterface $reactionRepository,
        private TagAwareCacheInterface $cache
    ) {
    }

    /**
     * Add reaction to message
     *
     * @throws JsonException
     * @throws Throwable
     */
    #[Route(path: '/v1/platform/message/{id}/react', name: 'message_add_reaction', methods: [Request::METHOD_POST])]
    public function addReaction(string $id, SymfonyUser $symfonyUser, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

        if (!isset($data['emoji'])) {
            return new JsonResponse([
                'error' => 'emoji is required',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $message = $this->messageRepository->findById(Uuid::fromString($id));

        if (!$message) {
            return new JsonResponse([
                'error' => 'Message not found',
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        $userId = Uuid::fromString($symfonyUser->getId());
        $emoji = $data['emoji'];

        // Check if reaction already exists
        $existingReaction = $this->reactionRepository->findByMessageAndUser($id, $userId, $emoji);

        if ($existingReaction) {
            return new JsonResponse([
                'error' => 'You already reacted with this emoji',
            ], JsonResponse::HTTP_CONFLICT);
        }

        // Create new reaction
        $reaction = new Reaction();
        $reaction->setMessage($message);
        $reaction->setUserId($userId);
        $reaction->setEmoji($emoji);

        $this->reactionRepository->save($reaction);

        // Invalidate cache
        $this->cache->invalidateTags([
            'messages',
            'conversation_' . $message->getConversation()->getId(),
            'message_reactions_' . $id,
        ]);

        return new JsonResponse($reaction->toArray(), JsonResponse::HTTP_CREATED);
    }

    /**
     * Remove reaction from message
     *
     * @throws JsonException
     */
    #[Route(path: '/v1/platform/message/{id}/react', name: 'message_remove_reaction', methods: [Request::METHOD_DELETE])]
    public function removeReaction(string $id, SymfonyUser $symfonyUser, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

        if (!isset($data['emoji'])) {
            return new JsonResponse([
                'error' => 'emoji is required',
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $message = $this->messageRepository->findById(Uuid::fromString($id));

        if (!$message) {
            return new JsonResponse([
                'error' => 'Message not found',
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        $userId = Uuid::fromString($symfonyUser->getId());
        $emoji = $data['emoji'];

        // Find reaction
        $reaction = $this->reactionRepository->findByMessageAndUser($id, $userId, $emoji);

        if (!$reaction) {
            return new JsonResponse([
                'error' => 'Reaction not found',
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        $this->reactionRepository->delete($reaction);

        // Invalidate cache
        $this->cache->invalidateTags([
            'messages',
            'conversation_' . $message->getConversation()->getId(),
            'message_reactions_' . $id,
        ]);

        return new JsonResponse(null, JsonResponse::HTTP_NO_CONTENT);
    }

    /**
     * List all reactions for a message
     */
    #[Route(path: '/v1/platform/message/{id}/reactions', name: 'message_list_reactions', methods: [Request::METHOD_GET])]
    public function listReactions(string $id): JsonResponse
    {
        $message = $this->messageRepository->findById(Uuid::fromString($id));

        if (!$message) {
            return new JsonResponse([
                'error' => 'Message not found',
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        $reactions = $this->reactionRepository->findByMessage($id);

        // Group reactions by emoji
        $groupedReactions = [];
        foreach ($reactions as $reaction) {
            $emoji = $reaction->getEmoji();
            if (!isset($groupedReactions[$emoji])) {
                $groupedReactions[$emoji] = [
                    'emoji' => $emoji,
                    'count' => 0,
                    'users' => [],
                ];
            }
            $groupedReactions[$emoji]['count']++;
            $groupedReactions[$emoji]['users'][] = $reaction->getUserId()->toString();
        }

        return new JsonResponse([
            'messageId' => $id,
            'reactions' => array_values($groupedReactions),
            'total' => count($reactions),
        ]);
    }
}
