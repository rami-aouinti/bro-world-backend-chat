<?php

declare(strict_types=1);

namespace App\Application\Service\Conversation;

use Psr\Cache\InvalidArgumentException;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

/**
 * @package App\Application\Service\Conversation
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
readonly class ConversationCacheService
{
    public function __construct(
        private TagAwareCacheInterface $cache
    ) {
    }

    /**
     * @throws InvalidArgumentException
     */
    public function getConversations(
        int $page,
        int $limit,
        callable $callback,
        string $userId
    ): array {
        $cacheKey = sprintf('conversations_page_%d_limit_%d_user_%s', $page, $limit, $userId);

        return $this->cache->get($cacheKey, function (ItemInterface $item) use ($callback) {
            $item->tag(['conversations']);
            $item->expiresAfter(300); // 5 minutes

            return $callback();
        });
    }

    /**
     * @throws InvalidArgumentException
     */
    public function getConversation(
        string $conversationId,
        callable $callback
    ): array {
        $cacheKey = sprintf('conversation_%s', $conversationId);

        return $this->cache->get($cacheKey, function (ItemInterface $item) use ($callback, $conversationId) {
            $item->tag(['conversations', 'conversation_' . $conversationId]);
            $item->expiresAfter(300); // 5 minutes

            return $callback();
        });
    }

    /**
     * @throws InvalidArgumentException
     */
    public function getConversationMessages(
        string $conversationId,
        int $page,
        int $limit,
        callable $callback
    ): array {
        $cacheKey = sprintf('conversation_%s_messages_page_%d_limit_%d', $conversationId, $page, $limit);

        return $this->cache->get($cacheKey, function (ItemInterface $item) use ($callback, $conversationId) {
            $item->tag(['conversations', 'conversation_' . $conversationId, 'messages']);
            $item->expiresAfter(300); // 5 minutes

            return $callback();
        });
    }

    public function invalidateConversations(): void
    {
        $this->cache->invalidateTags(['conversations']);
    }

    public function invalidateConversation(string $conversationId): void
    {
        $this->cache->invalidateTags(['conversation_' . $conversationId]);
    }

    public function invalidateMessages(): void
    {
        $this->cache->invalidateTags(['messages']);
    }
}
