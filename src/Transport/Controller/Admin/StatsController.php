<?php

declare(strict_types=1);

namespace App\Transport\Controller\Admin;

use App\Domain\Repository\Interfaces\ConversationRepositoryInterface;
use App\Domain\Repository\Interfaces\MessageRepositoryInterface;
use OpenApi\Attributes as OA;
use Psr\Cache\InvalidArgumentException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * @package App\Transport\Controller\Admin
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
#[AsController]
#[OA\Tag(name: 'Admin')]
readonly class StatsController
{
    public function __construct(
        private ConversationRepositoryInterface $conversationRepository,
        private MessageRepositoryInterface $messageRepository,
        private TagAwareCacheInterface $cache
    ) {
    }

    /**
     * Get platform statistics
     *
     * @throws InvalidArgumentException
     */
    #[Route('/api/admin/stats', name: 'admin_stats', methods: [Request::METHOD_GET])]
    public function __invoke(): JsonResponse
    {
        $stats = $this->cache->get('admin_stats', function (ItemInterface $item) {
            $item->tag(['admin_stats']);
            $item->expiresAfter(600); // 10 minutes

            return [
                'total_conversations' => $this->conversationRepository->countConversations(),
                'total_messages' => $this->messageRepository->countTotalMessages(),
                'timestamp' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            ];
        });

        return new JsonResponse($stats);
    }

    /**
     * Get detailed statistics with breakdown
     *
     * @throws InvalidArgumentException
     */
    #[Route('/api/admin/stats/detailed', name: 'admin_stats_detailed', methods: [Request::METHOD_GET])]
    public function detailed(): JsonResponse
    {
        $stats = $this->cache->get('admin_stats_detailed', function (ItemInterface $item) {
            $item->tag(['admin_stats']);
            $item->expiresAfter(600); // 10 minutes

            $conversations = $this->conversationRepository->findAll();
            $totalConversations = count($conversations);
            $totalMessages = $this->messageRepository->countTotalMessages();

            $averageMessagesPerConversation = $totalConversations > 0
                ? round($totalMessages / $totalConversations, 2)
                : 0;

            // Get conversations with message counts
            $conversationStats = array_map(function ($conversation) {
                return [
                    'id' => $conversation->getId(),
                    'title' => $conversation->getTitle(),
                    'userId' => $conversation->getUserId()->toString(),
                    'messageCount' => $conversation->getMessages()->count(),
                    'createdAt' => $conversation->getCreatedAt()?->format('Y-m-d H:i:s'),
                    'updatedAt' => $conversation->getUpdatedAt()?->format('Y-m-d H:i:s'),
                ];
            }, $conversations);

            // Sort by message count descending
            usort($conversationStats, fn($a, $b) => $b['messageCount'] <=> $a['messageCount']);

            return [
                'total_conversations' => $totalConversations,
                'total_messages' => $totalMessages,
                'average_messages_per_conversation' => $averageMessagesPerConversation,
                'top_conversations' => array_slice($conversationStats, 0, 10),
                'recent_conversations' => array_slice(
                    array_reverse($conversationStats),
                    0,
                    10
                ),
                'timestamp' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
            ];
        });

        return new JsonResponse($stats);
    }
}
