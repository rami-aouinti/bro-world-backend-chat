<?php

declare(strict_types=1);

namespace App\Domain\Message;

/**
 * @package App\Domain\Message
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
final readonly class MessageCreatedMessage
{
    public function __construct(
        private string $messageId,
        private string $conversationId,
        private string $userId,
        private string $content,
        private string $role
    ) {
    }

    public function getMessageId(): string
    {
        return $this->messageId;
    }

    public function getConversationId(): string
    {
        return $this->conversationId;
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function getRole(): string
    {
        return $this->role;
    }
}
