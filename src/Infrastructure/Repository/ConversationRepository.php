<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity\Conversation;
use App\Domain\Repository\Interfaces\ConversationRepositoryInterface;
use Bro\WorldCoreBundle\Infrastructure\Repository\BaseRepository;
use Ramsey\Uuid\UuidInterface;

/**
 * @package App\Infrastructure\Repository
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 *
 * @method Conversation|null find(string $id, ?int $lockMode = null, ?int $lockVersion = null)
 * @method Conversation|null findOneBy(array $criteria, ?array $orderBy = null)
 * @method Conversation[] findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null)
 * @method Conversation[] findAll()
 */
class ConversationRepository extends BaseRepository implements ConversationRepositoryInterface
{
    protected static string $entityName = Conversation::class;

    public function save(Conversation $conversation): void
    {
        $this->getEntityManager()->persist($conversation);
        $this->getEntityManager()->flush();
    }

    public function findById(UuidInterface $id): ?Conversation
    {
        return $this->find($id->toString());
    }

    public function findByUserId(UuidInterface $userId): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.userId = :userId')
            ->setParameter('userId', $userId->toString())
            ->orderBy('c.updatedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findWithRelations(int $limit, int $offset): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.messages', 'm')
            ->addSelect('m')
            ->orderBy('c.updatedAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }

    public function countConversations(): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countConversationsByUser(UuidInterface $userId): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.userId = :userId')
            ->setParameter('userId', $userId->toString())
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function delete(Conversation $conversation): void
    {
        $this->getEntityManager()->remove($conversation);
        $this->getEntityManager()->flush();
    }
}
