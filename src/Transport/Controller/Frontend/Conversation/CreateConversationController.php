<?php

declare(strict_types=1);

namespace App\Transport\Controller\Frontend\Conversation;

use App\Application\Service\Conversation\ConversationService;
use Bro\WorldCoreBundle\Infrastructure\ValueObject\SymfonyUser;
use Ramsey\Uuid\Uuid;
use JsonException;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

/**
 * @package App\Transport\Controller\Frontend\Conversation
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
#[AsController]
#[OA\Tag(name: 'Chat')]
readonly class CreateConversationController
{
    public function __construct(
        private ConversationService $conversationService
    ) {
    }

    /**
     * Create a new conversation
     *
     * @throws JsonException
     * @throws Throwable
     */
    #[Route(path: '/v1/platform/conversation', name: 'conversation_create', methods: [Request::METHOD_POST])]
    public function __invoke(Request $request, ?SymfonyUser $symfonyUser = null): JsonResponse
    {
        $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $userId = $data['userId'] ?? $symfonyUser?->getId();

        if ($userId === null) {
            return new JsonResponse(['error' => 'userId is required'], Response::HTTP_BAD_REQUEST);
        }

        try {
            Uuid::fromString($userId);
        } catch (Throwable) {
            return new JsonResponse(['error' => 'Invalid userId format'], Response::HTTP_BAD_REQUEST);
        }

        $response = $this->conversationService->executeCreateConversationCommand($userId, $data);

        return new JsonResponse($response, JsonResponse::HTTP_CREATED);
    }
}
