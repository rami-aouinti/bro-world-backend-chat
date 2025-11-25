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
use Stringable;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Throwable;

/**
 * @package App\Domain\Entity
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
#[ORM\Entity]
#[ORM\Table(name: 'messages')]
class Message implements EntityInterface, Stringable
{
    use Timestampable;
    use Uuid;

    final public const string SET_MESSAGE_INDEX = 'set.MessageIndex';
    final public const string ROLE_USER = 'user';
    final public const string ROLE_ASSISTANT = 'assistant';
    final public const string ROLE_SYSTEM = 'system';

    /**
     * Unique Message ID
     */
    #[ORM\Id]
    #[ORM\Column(
        name: 'id',
        type: UuidBinaryOrderedTimeType::NAME,
        unique: true,
        nullable: false,
    )]
    #[Groups([
        'Message',
        'Message.id',
        'Message_Show',
        self::SET_MESSAGE_INDEX,
    ])]
    private UuidInterface $id;

    #[ORM\ManyToOne(targetEntity: Conversation::class, inversedBy: 'messages')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups([
        'Message',
        'Message_Show',
    ])]
    protected ?Conversation $conversation = null;

    #[ORM\Column(type: UuidBinaryOrderedTimeType::NAME)]
    #[Groups([
        'Message',
        'Message_Show',
        self::SET_MESSAGE_INDEX,
    ])]
    protected UuidInterface $userId;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups([
        'Message',
        'Message_Show',
        self::SET_MESSAGE_INDEX,
    ])]
    protected ?string $content = null;

    #[ORM\Column(type: Types::STRING, length: 50)]
    #[Assert\NotBlank]
    #[Assert\Choice(choices: [self::ROLE_USER, self::ROLE_ASSISTANT, self::ROLE_SYSTEM])]
    #[Groups([
        'Message',
        'Message_Show',
        self::SET_MESSAGE_INDEX,
    ])]
    protected string $role;

    #[ORM\Column(type: Types::STRING, nullable: true)]
    #[Groups([
        'Message',
        'Message_Show',
        self::SET_MESSAGE_INDEX,
    ])]
    protected ?string $mediaUrl = null;

    #[ORM\Column(type: Types::STRING, nullable: true)]
    #[Groups([
        'Message',
        'Message_Show',
        self::SET_MESSAGE_INDEX,
    ])]
    protected ?string $mediaType = null;

    #[ORM\Column(type: Types::STRING, nullable: true)]
    #[Groups([
        'Message',
        'Message_Show',
        self::SET_MESSAGE_INDEX,
    ])]
    protected ?string $attachmentUrl = null;

    #[ORM\Column(type: Types::STRING, nullable: true)]
    #[Groups([
        'Message',
        'Message_Show',
        self::SET_MESSAGE_INDEX,
    ])]
    protected ?string $attachmentType = null;

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(name: 'reply_to_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    #[Groups([
        'Message',
        'Message_Show',
    ])]
    protected ?self $replyTo = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Groups([
        'Message',
        'Message_Show',
        self::SET_MESSAGE_INDEX,
    ])]
    protected ?array $metadata = null;

    /**
     * @throws Throwable
     */
    public function __construct()
    {
        $this->id = $this->createUuid();
    }

    public function __toString(): string
    {
        return substr($this->getContent(), 0, 50) . '...';
    }

    public function getId(): string
    {
        return $this->id->toString();
    }

    public function getConversation(): ?Conversation
    {
        return $this->conversation;
    }

    public function setConversation(?Conversation $conversation): self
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

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): self
    {
        $this->content = $content;

        return $this;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): self
    {
        $this->role = $role;

        return $this;
    }

    public function getMediaUrl(): ?string
    {
        return $this->mediaUrl;
    }

    public function setMediaUrl(?string $mediaUrl): self
    {
        $this->mediaUrl = $mediaUrl;

        return $this;
    }

    public function getMediaType(): ?string
    {
        return $this->mediaType;
    }

    public function setMediaType(?string $mediaType): self
    {
        $this->mediaType = $mediaType;

        return $this;
    }

    public function getAttachmentUrl(): ?string
    {
        return $this->attachmentUrl;
    }

    public function setAttachmentUrl(?string $attachmentUrl): self
    {
        $this->attachmentUrl = $attachmentUrl;

        return $this;
    }

    public function getAttachmentType(): ?string
    {
        return $this->attachmentType;
    }

    public function setAttachmentType(?string $attachmentType): self
    {
        $this->attachmentType = $attachmentType;

        return $this;
    }

    public function getReplyTo(): ?self
    {
        return $this->replyTo;
    }

    public function setReplyTo(?self $replyTo): self
    {
        $this->replyTo = $replyTo;

        return $this;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): self
    {
        $this->metadata = $metadata;

        return $this;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->getId(),
            'conversationId' => $this->getConversation()?->getId(),
            'userId' => $this->getUserId()->toString(),
            'content' => $this->getContent(),
            'role' => $this->getRole(),
            'mediaUrl' => $this->getMediaUrl(),
            'mediaType' => $this->getMediaType(),
            'attachmentUrl' => $this->getAttachmentUrl(),
            'attachmentType' => $this->getAttachmentType(),
            'replyTo' => $this->getReplyTo() ? [
                'id' => $this->getReplyTo()->getId(),
                'content' => $this->getReplyTo()->getContent(),
                'userId' => $this->getReplyTo()->getUserId()->toString(),
            ] : null,
            'metadata' => $this->getMetadata(),
            'createdAt' => $this->getCreatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}
