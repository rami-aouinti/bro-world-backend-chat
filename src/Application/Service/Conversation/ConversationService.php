<?php

declare(strict_types=1);

namespace App\Application\Service\Conversation;

use App\Application\DTO\Conversation\ConversationCreate;
use App\Application\Resource\ConversationResource;
use App\Domain\Entity\Conversation;
use Bro\WorldCoreBundle\Infrastructure\ValueObject\SymfonyUser;
use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\Request;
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
    public function executeCreateConversationCommand(SymfonyUser $symfonyUser, Request $request): array
    {
        $data = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $dto = new ConversationCreate();
        $dto->setUserId(Uuid::fromString($symfonyUser->getId()));
        $dto->setTitle($data['title'] ?? null);

        /** @var Conversation $conversation */
        $conversation = $this->conversationResource->create($dto);

        // Invalidate cache
        $this->cache->invalidateTags(['conversations', 'user_conversations_' . $symfonyUser->getId()]);

        return $conversation->toArray();
    }
}
