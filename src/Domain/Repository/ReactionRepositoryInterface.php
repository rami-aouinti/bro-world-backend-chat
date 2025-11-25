<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Reaction;
use Ramsey\Uuid\UuidInterface;

/**
 * @package App\Domain\Repository
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
interface ReactionRepositoryInterface
{
    public function save(Reaction $reaction): void;

    public function findById(UuidInterface $id): ?Reaction;

    public function findByMessage(string $messageId): array;

    public function findByMessageAndUser(string $messageId, UuidInterface $userId, string $emoji): ?Reaction;

    public function countByMessageAndEmoji(string $messageId, string $emoji): int;

    public function delete(Reaction $reaction): void;
}
