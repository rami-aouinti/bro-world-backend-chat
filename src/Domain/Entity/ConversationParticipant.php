<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use Bro\WorldCoreBundle\Domain\Entity\Interfaces\EntityInterface;
use Bro\WorldCoreBundle\Domain\Entity\Traits\Timestampable;
use Bro\WorldCoreBundle\Domain\Entity\Traits\Uuid;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Doctrine\UuidBinaryOrderedTimeType;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Annotation\Groups;
use Throwable;

/**
 * @package App\Domain\Entity
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
#[ORM\Entity]
#[ORM\Table(name: 'conversation_participants')]
#[ORM\UniqueConstraint(name: 'unique_conversation_user', columns: ['conversation_id', 'user_id'])]
#[ORM\Index(columns: ['conversation_id'], name: 'idx_conversation')]
#[ORM\Index(columns: ['user_id'], name: 'idx_user')]
class ConversationParticipant implements EntityInterface
{
    use Uuid;
    use Timestampable;

    #[ORM\Id]
    #[ORM\Column(
        name: 'id',
        type: UuidBinaryOrderedTimeType::NAME,
        unique: true,
        nullable: false,
    )]
    #[Groups(['ConversationParticipant', 'ConversationParticipant.id'])]
    private UuidInterface $id;

    #[ORM\ManyToOne(targetEntity: Conversation::class, inversedBy: 'participants')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['ConversationParticipant'])]
    private Conversation $conversation;

    #[ORM\Column(type: UuidBinaryOrderedTimeType::NAME)]
    #[Groups(['ConversationParticipant', 'Conversation'])]
    private UuidInterface $userId;

    #[ORM\Column(type: Types::BOOLEAN)]
    #[Groups(['ConversationParticipant', 'Conversation'])]
    private bool $isAdmin = false;

    #[ORM\Column(type: Types::BOOLEAN)]
    #[Groups(['ConversationParticipant', 'Conversation'])]
    private bool $isMuted = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[Groups(['ConversationParticipant'])]
    private ?\DateTimeImmutable $lastReadAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    #[Groups(['ConversationParticipant'])]
    private ?\DateTimeImmutable $joinedAt = null;

    /**
     * @throws Throwable
     */
    public function __construct()
    {
        $this->id = $this->createUuid();
        $this->isAdmin = false;
        $this->isMuted = false;
        $this->joinedAt = new \DateTimeImmutable();
    }

    public function getId(): string
    {
        return $this->id->toString();
    }

    public function getConversation(): Conversation
    {
        return $this->conversation;
    }

    public function setConversation(Conversation $conversation): self
    {
        $this->conversation = $conversation;

        return $this;
    }

    public function getUserId(): UuidInterface
    {
        return $this->userId;
    }

    public function setUserId(UuidInterface $userId): self
    {
        $this->userId = $userId;

        return $this;
    }

    public function isAdmin(): bool
    {
        return $this->isAdmin;
    }

    public function setIsAdmin(bool $isAdmin): self
    {
        $this->isAdmin = $isAdmin;

        return $this;
    }

    public function isMuted(): bool
    {
        return $this->isMuted;
    }

    public function setIsMuted(bool $isMuted): self
    {
        $this->isMuted = $isMuted;

        return $this;
    }

    public function getLastReadAt(): ?\DateTimeImmutable
    {
        return $this->lastReadAt;
    }

    public function setLastReadAt(?\DateTimeImmutable $lastReadAt): self
    {
        $this->lastReadAt = $lastReadAt;

        return $this;
    }

    public function getJoinedAt(): ?\DateTimeImmutable
    {
        return $this->joinedAt;
    }

    public function setJoinedAt(?\DateTimeImmutable $joinedAt): self
    {
        $this->joinedAt = $joinedAt;

        return $this;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->getId(),
            'conversationId' => $this->getConversation()->getId(),
            'userId' => $this->getUserId()->toString(),
            'isAdmin' => $this->isAdmin(),
            'isMuted' => $this->isMuted(),
            'lastReadAt' => $this->getLastReadAt()?->format('Y-m-d H:i:s'),
            'joinedAt' => $this->getJoinedAt()?->format('Y-m-d H:i:s'),
            'createdAt' => $this->getCreatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}
