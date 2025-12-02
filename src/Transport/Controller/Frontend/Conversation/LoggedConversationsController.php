<?php

declare(strict_types=1);

namespace App\Transport\Controller\Frontend\Conversation;

use App\Application\Service\Conversation\ConversationCacheService;
use App\Domain\Entity\Message;
use App\Domain\Repository\Interfaces\ConversationRepositoryInterface;
use Bro\WorldCoreBundle\Infrastructure\ValueObject\SymfonyUser;
use OpenApi\Attributes as OA;
use Psr\Cache\InvalidArgumentException;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * @package App\Transport\Controller\Frontend\Conversation
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
#[AsController]
#[OA\Tag(name: 'Chat')]
readonly class LoggedConversationsController
{
    public function __construct(
        private ConversationRepositoryInterface $conversationRepository,
        private ConversationCacheService $conversationCacheService
    ) {
    }

    /**
     * Get conversations for logged-in user
     *
     * @throws InvalidArgumentException
     */
    #[Route('/v1/platform/conversation', name: 'private_conversation_index', methods: [Request::METHOD_GET])]
    public function __invoke(Request $request, ?SymfonyUser $symfonyUser = null): JsonResponse
    {
        $page = max(1, (int)$request->query->get('page', 1));
        $limit = (int)$request->query->get('limit', 10);
        $offset = ($page - 1) * $limit;

        $userId = $request->query->get('userId') ?? $symfonyUser?->getId();

        if ($userId === null) {
            return new JsonResponse(['error' => 'userId is required'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $userUuid = Uuid::fromString($userId);
        } catch (\Throwable) {
            return new JsonResponse(['error' => 'Invalid userId format'], Response::HTTP_BAD_REQUEST);
        }

        $result = $this->conversationCacheService->getConversations(
            $page,
            $limit,
            function () use ($limit, $offset, $userUuid, $page) {
                $conversations = $this->conversationRepository->findByUserId($userUuid);
                $total = $this->conversationRepository->countConversationsByUser($userUuid);

                $data = array_map(
                    fn ($conversation) => $conversation->toArray(),
                    array_slice($conversations, $offset, $limit)
                );

                return [
                    'conversations' => $data,
                    'total' => $total,
                    'page' => $page,
                    'limit' => $limit,
                ];
            },
            (string) $userUuid
        );

        return new JsonResponse($result);
    }

    /**
     * Get conversation messages
     *
     * @throws InvalidArgumentException
     */
    #[Route('/private/conversation/{id}/messages', name: 'private_conversation_messages', methods: ['GET'])]
    public function messages(string $id, Request $request): JsonResponse
    {
        $page = max(1, (int)$request->query->get('page', 1));
        $limit = (int)$request->query->get('limit', 50);
        $offset = ($page - 1) * $limit;

        $payload = $this->conversationCacheService->getConversationMessages(
            $id,
            $page,
            $limit,
            function () use ($id, $limit, $offset) {
                $messages = $this->conversationRepository->findById(Uuid::fromString($id))?->getMessages()->toArray() ?? [];
                $total = count($messages);

                $data = array_map(
                    fn (Message $message) => $message->toArray(),
                    array_slice($messages, $offset, $limit)
                );

                return [
                    'messages' => $data,
                    'total' => $total,
                    'page' => $page,
                ];
            }
        );

        return new JsonResponse($payload);
    }

    /**
     * Get single conversation
     *
     * @throws InvalidArgumentException
     */
    #[Route('/private/conversation/{id}', name: 'private_conversation_show', methods: ['GET'])]
    public function show(string $id): JsonResponse
    {
        $payload = $this->conversationCacheService->getConversation(
            $id,
            function () use ($id) {
                $conversation = $this->conversationRepository->findById(Uuid::fromString($id));

                if (!$conversation) {
                    return [
                        'error' => 'Conversation not found',
                    ];
                }

                return $conversation->toArray();
            }
        );

        if (isset($payload['error'])) {
            return new JsonResponse($payload, 404);
        }

        return new JsonResponse($payload);
    }
}
