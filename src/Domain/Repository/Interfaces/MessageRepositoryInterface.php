<?php

declare(strict_types=1);

namespace App\Domain\Repository\Interfaces;

use App\Domain\Entity\Message;
use Ramsey\Uuid\UuidInterface;

/**
 * @package App\Domain\Repository
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
interface MessageRepositoryInterface
{
    public function save(Message $message): void;

    public function findById(UuidInterface $id): ?Message;

    public function findByConversationId(string $conversationId): array;

    public function countMessagesByConversation(string $conversationId): int;

    public function countTotalMessages(): int;

    public function delete(Message $message): void;
}
