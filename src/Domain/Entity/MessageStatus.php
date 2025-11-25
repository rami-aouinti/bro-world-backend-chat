<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Enum\MessageStatusType;
use Bro\WorldCoreBundle\Domain\Entity\Interfaces\EntityInterface;
use Bro\WorldCoreBundle\Domain\Entity\Traits\Timestampable;
use Bro\WorldCoreBundle\Domain\Entity\Traits\Uuid;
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
#[ORM\Table(name: 'message_status')]
#[ORM\Index(columns: ['message_id', 'user_id'], name: 'idx_message_user')]
class MessageStatus implements EntityInterface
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
    #[Groups(['MessageStatus', 'MessageStatus.id'])]
    private UuidInterface $id;

    #[ORM\ManyToOne(targetEntity: Message::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups(['MessageStatus'])]
    private Message $message;

    #[ORM\Column(type: UuidBinaryOrderedTimeType::NAME)]
    #[Groups(['MessageStatus'])]
    private UuidInterface $userId;

    #[ORM\Column(type: 'string', enumType: MessageStatusType::class)]
    #[Groups(['MessageStatus'])]
    private MessageStatusType $status = MessageStatusType::DELIVERED;

    /**
     * @throws Throwable
     */
    public function __construct()
    {
        $this->id = $this->createUuid();
        $this->status = MessageStatusType::DELIVERED;
    }

    public function getId(): string
    {
        return $this->id->toString();
    }

    public function setId(UuidInterface $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function getMessage(): Message
    {
        return $this->message;
    }

    public function setMessage(Message $message): self
    {
        $this->message = $message;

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

    public function getStatus(): MessageStatusType
    {
        return $this->status;
    }

    public function setStatus(MessageStatusType $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->getId(),
            'messageId' => $this->getMessage()->getId(),
            'userId' => $this->getUserId()->toString(),
            'status' => $this->getStatus()->value,
            'createdAt' => $this->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updatedAt' => $this->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}
