<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\MessageStatus;
use App\Domain\Enum\MessageStatusType;
use Ramsey\Uuid\UuidInterface;

/**
 * @package App\Domain\Repository
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
interface MessageStatusRepositoryInterface
{
    public function save(MessageStatus $messageStatus): void;

    public function findById(UuidInterface $id): ?MessageStatus;

    public function findByMessageAndUser(string $messageId, UuidInterface $userId): ?MessageStatus;

    public function findByMessage(string $messageId): array;

    public function updateStatus(string $messageId, UuidInterface $userId, MessageStatusType $status): void;

    public function delete(MessageStatus $messageStatus): void;
}
