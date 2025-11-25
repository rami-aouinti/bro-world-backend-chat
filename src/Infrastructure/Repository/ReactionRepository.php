<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository;

use App\Domain\Entity\Reaction;
use App\Domain\Repository\ReactionRepositoryInterface;
use Bro\WorldCoreBundle\Infrastructure\Repository\BaseRepository;
use Ramsey\Uuid\UuidInterface;

/**
 * @package App\Infrastructure\Repository
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 *
 * @method Reaction|null find(string $id, ?int $lockMode = null, ?int $lockVersion = null)
 * @method Reaction|null findOneBy(array $criteria, ?array $orderBy = null)
 * @method Reaction[] findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null)
 * @method Reaction[] findAll()
 */
class ReactionRepository extends BaseRepository implements ReactionRepositoryInterface
{
    protected static string $entityName = Reaction::class;

    public function save(Reaction $reaction): void
    {
        $this->getEntityManager()->persist($reaction);
        $this->getEntityManager()->flush();
    }

    public function findById(UuidInterface $id): ?Reaction
    {
        return $this->find($id->toString());
    }

    public function findByMessage(string $messageId): array
    {
        return $this->createQueryBuilder('r')
            ->join('r.message', 'm')
            ->where('m.id = :messageId')
            ->setParameter('messageId', $messageId)
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findByMessageAndUser(string $messageId, UuidInterface $userId, string $emoji): ?Reaction
    {
        return $this->createQueryBuilder('r')
            ->join('r.message', 'm')
            ->where('m.id = :messageId')
            ->andWhere('r.userId = :userId')
            ->andWhere('r.emoji = :emoji')
            ->setParameter('messageId', $messageId)
            ->setParameter('userId', $userId->toString())
            ->setParameter('emoji', $emoji)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function countByMessageAndEmoji(string $messageId, string $emoji): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->join('r.message', 'm')
            ->where('m.id = :messageId')
            ->andWhere('r.emoji = :emoji')
            ->setParameter('messageId', $messageId)
            ->setParameter('emoji', $emoji)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function delete(Reaction $reaction): void
    {
        $this->getEntityManager()->remove($reaction);
        $this->getEntityManager()->flush();
    }
}
