<?php

declare(strict_types=1);

namespace App\Domain\Repository\Interfaces;

use App\Domain\Entity\Conversation;
use Ramsey\Uuid\UuidInterface;

/**
 * @package App\Domain\Repository
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
interface ConversationRepositoryInterface
{
    public function save(Conversation $conversation): void;

    public function findById(UuidInterface $id): ?Conversation;

    public function findByUserId(UuidInterface $userId): array;

    public function findWithRelations(int $limit, int $offset): array;

    public function countConversations(): int;

    public function countConversationsByUser(UuidInterface $userId): int;

    public function delete(Conversation $conversation): void;
}
