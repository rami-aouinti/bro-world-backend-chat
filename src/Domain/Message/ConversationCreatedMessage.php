<?php

declare(strict_types=1);

namespace App\Domain\Message;

/**
 * @package App\Domain\Message
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
final readonly class ConversationCreatedMessage
{
    public function __construct(
        private string $conversationId,
        private string $userId,
        private ?string $title = null
    ) {
    }

    public function getConversationId(): string
    {
        return $this->conversationId;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }
}
