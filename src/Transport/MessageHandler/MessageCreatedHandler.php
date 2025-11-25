<?php

declare(strict_types=1);

namespace App\Transport\MessageHandler;

use App\Domain\Message\MessageCreatedMessage;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * @package App\Transport\MessageHandler
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
#[AsMessageHandler]
final readonly class MessageCreatedHandler
{
    public function __construct(
        private LoggerInterface $logger
    ) {
    }

    public function __invoke(MessageCreatedMessage $message): void
    {
        $this->logger->info('Message created', [
            'messageId' => $message->getMessageId(),
            'conversationId' => $message->getConversationId(),
            'userId' => $message->getUserId(),
            'role' => $message->getRole(),
        ]);

        // Additional async processing can be added here
        // For example: AI processing, sentiment analysis, notifications, etc.
    }
}
