<?php

declare(strict_types=1);

namespace App\Transport\MessageHandler;

use App\Domain\Message\ConversationCreatedMessage;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * @package App\Transport\MessageHandler
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
#[AsMessageHandler]
final readonly class ConversationCreatedHandler
{
    public function __construct(
        private LoggerInterface $logger
    ) {
    }

    public function __invoke(ConversationCreatedMessage $message): void
    {
        $this->logger->info('Conversation created', [
            'conversationId' => $message->getConversationId(),
            'userId' => $message->getUserId(),
            'title' => $message->getTitle(),
        ]);

        // Additional async processing can be added here
        // For example: sending notifications, updating analytics, etc.
    }
}
