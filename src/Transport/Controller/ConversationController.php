<?php

declare(strict_types=1);

namespace App\Transport\Controller;

use App\Domain\Entity\Conversation;
use App\Domain\Entity\Message;
use App\Domain\Repository\Interfaces\ConversationRepositoryInterface;
use App\Domain\Repository\Interfaces\MessageRepositoryInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Uid\UuidV4;

#[Route('/api/conversations', name: 'api_conversations_')]
class ConversationController extends AbstractController
{
    public function __construct(
        private readonly ConversationRepositoryInterface $conversationRepository,
        private readonly MessageRepositoryInterface $messageRepository,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $userId = $request->query->get('userId');

        if (!$userId) {
            return $this->json(['error' => 'userId is required'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $userUuid = new UuidV4($userId);
            $conversations = $this->conversationRepository->findByUserId($userUuid);

            return $this->json([
                'conversations' => array_map(fn(Conversation $c) => [
                    'id' => (string) $c->getId(),
                    'userId' => (string) $c->getUserId(),
                    'title' => $c->getTitle(),
                    'createdAt' => $c->getCreatedAt()->format('c'),
                    'updatedAt' => $c->getUpdatedAt()->format('c'),
                    'messagesCount' => $c->getMessages()->count(),
                ], $conversations),
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Invalid userId format'], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['userId'])) {
            return $this->json(['error' => 'userId is required'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $userUuid = new UuidV4($data['userId']);

            $conversation = new Conversation();
            $conversation->setUserId($userUuid);
            $conversation->setTitle($data['title'] ?? null);

            $this->conversationRepository->save($conversation);

            return $this->json([
                'id' => (string) $conversation->getId(),
                'userId' => (string) $conversation->getUserId(),
                'title' => $conversation->getTitle(),
                'createdAt' => $conversation->getCreatedAt()->format('c'),
                'updatedAt' => $conversation->getUpdatedAt()->format('c'),
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Failed to create conversation'], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'get', methods: ['GET'])]
    public function get(string $id): JsonResponse
    {
        try {
            $uuid = new UuidV4($id);
            $conversation = $this->conversationRepository->findById($uuid);

            if (!$conversation) {
                return $this->json(['error' => 'Conversation not found'], Response::HTTP_NOT_FOUND);
            }

            return $this->json([
                'id' => (string) $conversation->getId(),
                'userId' => (string) $conversation->getUserId(),
                'title' => $conversation->getTitle(),
                'createdAt' => $conversation->getCreatedAt()->format('c'),
                'updatedAt' => $conversation->getUpdatedAt()->format('c'),
                'messages' => array_map(fn(Message $m) => [
                    'id' => (string) $m->getId(),
                    'userId' => (string) $m->getUserId(),
                    'content' => $m->getContent(),
                    'role' => $m->getRole(),
                    'createdAt' => $m->getCreatedAt()->format('c'),
                    'metadata' => $m->getMetadata(),
                ], $conversation->getMessages()->toArray()),
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Invalid conversation id'], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'update', methods: ['PATCH'])]
    public function update(string $id, Request $request): JsonResponse
    {
        try {
            $uuid = new UuidV4($id);
            $conversation = $this->conversationRepository->findById($uuid);

            if (!$conversation) {
                return $this->json(['error' => 'Conversation not found'], Response::HTTP_NOT_FOUND);
            }

            $data = json_decode($request->getContent(), true);

            if (isset($data['title'])) {
                $conversation->setTitle($data['title']);
            }

            $conversation->setUpdatedAt(new \DateTimeImmutable());
            $this->conversationRepository->save($conversation);

            return $this->json([
                'id' => (string) $conversation->getId(),
                'userId' => (string) $conversation->getUserId(),
                'title' => $conversation->getTitle(),
                'createdAt' => $conversation->getCreatedAt()->format('c'),
                'updatedAt' => $conversation->getUpdatedAt()->format('c'),
            ]);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Failed to update conversation'], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(string $id): JsonResponse
    {
        try {
            $uuid = new UuidV4($id);
            $conversation = $this->conversationRepository->findById($uuid);

            if (!$conversation) {
                return $this->json(['error' => 'Conversation not found'], Response::HTTP_NOT_FOUND);
            }

            $this->conversationRepository->delete($conversation);

            return $this->json(null, Response::HTTP_NO_CONTENT);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Failed to delete conversation'], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/{id}/messages', name: 'add_message', methods: ['POST'])]
    public function addMessage(string $id, Request $request): JsonResponse
    {
        try {
            $uuid = new UuidV4($id);
            $conversation = $this->conversationRepository->findById($uuid);

            if (!$conversation) {
                return $this->json(['error' => 'Conversation not found'], Response::HTTP_NOT_FOUND);
            }

            $data = json_decode($request->getContent(), true);

            if (!isset($data['userId']) || !isset($data['content']) || !isset($data['role'])) {
                return $this->json(['error' => 'userId, content and role are required'], Response::HTTP_BAD_REQUEST);
            }

            $userUuid = new UuidV4($data['userId']);

            $message = new Message();
            $message->setConversation($conversation);
            $message->setUserId($userUuid);
            $message->setContent($data['content']);
            $message->setRole($data['role']);
            $message->setMetadata($data['metadata'] ?? null);

            $this->messageRepository->save($message);

            $conversation->setUpdatedAt(new \DateTimeImmutable());
            $this->conversationRepository->save($conversation);

            return $this->json([
                'id' => (string) $message->getId(),
                'conversationId' => (string) $conversation->getId(),
                'userId' => (string) $message->getUserId(),
                'content' => $message->getContent(),
                'role' => $message->getRole(),
                'createdAt' => $message->getCreatedAt()->format('c'),
                'metadata' => $message->getMetadata(),
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Failed to add message: ' . $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }
    }
}
