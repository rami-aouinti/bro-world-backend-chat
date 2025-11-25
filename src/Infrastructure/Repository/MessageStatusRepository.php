<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity\MessageStatus;
use App\Domain\Enum\MessageStatusType;
use App\Domain\Repository\MessageStatusRepositoryInterface;
use Bro\WorldCoreBundle\Infrastructure\Repository\BaseRepository;
use Ramsey\Uuid\UuidInterface;

/**
 * @package App\Infrastructure\Repository
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 *
 * @method MessageStatus|null find(string $id, ?int $lockMode = null, ?int $lockVersion = null)
 * @method MessageStatus|null findOneBy(array $criteria, ?array $orderBy = null)
 * @method MessageStatus[] findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null)
 * @method MessageStatus[] findAll()
 */
class MessageStatusRepository extends BaseRepository implements MessageStatusRepositoryInterface
{
    protected static string $entityName = MessageStatus::class;

    public function save(MessageStatus $messageStatus): void
    {
        $this->getEntityManager()->persist($messageStatus);
        $this->getEntityManager()->flush();
    }

    public function findById(UuidInterface $id): ?MessageStatus
    {
        return $this->find($id->toString());
    }

    public function findByMessageAndUser(string $messageId, UuidInterface $userId): ?MessageStatus
    {
        return $this->createQueryBuilder('ms')
            ->join('ms.message', 'm')
            ->where('m.id = :messageId')
            ->andWhere('ms.userId = :userId')
            ->setParameter('messageId', $messageId)
            ->setParameter('userId', $userId->toString())
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findByMessage(string $messageId): array
    {
        return $this->createQueryBuilder('ms')
            ->join('ms.message', 'm')
            ->where('m.id = :messageId')
            ->setParameter('messageId', $messageId)
            ->orderBy('ms.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function updateStatus(string $messageId, UuidInterface $userId, MessageStatusType $status): void
    {
        $messageStatus = $this->findByMessageAndUser($messageId, $userId);

        if ($messageStatus) {
            $messageStatus->setStatus($status);
            $this->save($messageStatus);
        }
    }

    public function delete(MessageStatus $messageStatus): void
    {
        $this->getEntityManager()->remove($messageStatus);
        $this->getEntityManager()->flush();
    }
}
