<?php

declare(strict_types=1);

namespace App\Application\Service\Conversation;

use App\Application\DTO\Conversation\ConversationCreate;
use App\Application\Resource\ConversationResource;
use App\Domain\Entity\Conversation;
use Ramsey\Uuid\Uuid;
use Symfony\Contracts\Cache\TagAwareCacheInterface;
use Throwable;

/**
 * @package App\Application\Service\Conversation
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
readonly class ConversationService
{
    public function __construct(
        private ConversationResource $conversationResource,
        private TagAwareCacheInterface $cache,
    ) {
    }

    /**
     * @throws Throwable
     */
    public function executeCreateConversationCommand(string $userId, array $payload): array
    {
        $dto = new ConversationCreate();
        $dto->setUserId(Uuid::fromString($userId));
        $dto->setTitle($payload['title'] ?? null);

        /** @var Conversation $conversation */
        $conversation = $this->conversationResource->create($dto);

        // Invalidate cache
        $this->cache->invalidateTags(['conversations', 'user_conversations_' . $userId]);

        return $conversation->toArray();
    }
}
