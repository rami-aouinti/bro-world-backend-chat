<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity\Message;
use App\Domain\Repository\Interfaces\MessageRepositoryInterface;
use Bro\WorldCoreBundle\Infrastructure\Repository\BaseRepository;
use Ramsey\Uuid\UuidInterface;

/**
 * @package App\Infrastructure\Repository
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 *
 * @method Message|null find(string $id, ?int $lockMode = null, ?int $lockVersion = null)
 * @method Message|null findOneBy(array $criteria, ?array $orderBy = null)
 * @method Message[] findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null)
 * @method Message[] findAll()
 */
class MessageRepository extends BaseRepository implements MessageRepositoryInterface
{
    protected static string $entityName = Message::class;

    public function save(Message $message): void
    {
        $this->getEntityManager()->persist($message);
        $this->getEntityManager()->flush();
    }

    public function findById(UuidInterface $id): ?Message
    {
        return $this->find($id->toString());
    }

    public function findByConversationId(string $conversationId): array
    {
        return $this->createQueryBuilder('m')
            ->join('m.conversation', 'c')
            ->where('c.id = :conversationId')
            ->setParameter('conversationId', $conversationId)
            ->orderBy('m.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countMessagesByConversation(string $conversationId): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->join('m.conversation', 'c')
            ->where('c.id = :conversationId')
            ->setParameter('conversationId', $conversationId)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countTotalMessages(): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function delete(Message $message): void
    {
        $this->getEntityManager()->remove($message);
        $this->getEntityManager()->flush();
    }
}
