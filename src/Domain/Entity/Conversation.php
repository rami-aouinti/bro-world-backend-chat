<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Enum\ConversationType;
use Bro\WorldCoreBundle\Domain\Entity\Interfaces\EntityInterface;
use Bro\WorldCoreBundle\Domain\Entity\Traits\Timestampable;
use Bro\WorldCoreBundle\Domain\Entity\Traits\Uuid;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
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
#[ORM\Table(name: 'conversations')]
#[ORM\Index(columns: ['chat_id'], name: 'idx_chat')]
#[ORM\Index(columns: ['type'], name: 'idx_type')]
class Conversation implements EntityInterface, Stringable
{
    use Timestampable;
    use Uuid;

    final public const string SET_CONVERSATION_INDEX = 'set.ConversationIndex';

    /**
     * Unique Conversation ID
     */
    #[ORM\Id]
    #[ORM\Column(
        name: 'id',
        type: UuidBinaryOrderedTimeType::NAME,
        unique: true,
        nullable: false,
    )]
    #[Groups([
        'Conversation',
        'Conversation.id',
        'Conversation_Show',
        self::SET_CONVERSATION_INDEX,
    ])]
    private UuidInterface $id;

    #[ORM\ManyToOne(targetEntity: Chat::class, inversedBy: 'conversations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Groups([
        'Conversation',
        'Conversation_Show',
        self::SET_CONVERSATION_INDEX,
    ])]
    protected ?Chat $chat = null;

    #[ORM\Column(type: Types::STRING, enumType: ConversationType::class)]
    #[Groups([
        'Conversation',
        'Conversation_Show',
        self::SET_CONVERSATION_INDEX,
    ])]
    protected ConversationType $type;

    #[ORM\Column(type: UuidBinaryOrderedTimeType::NAME, nullable: true)]
    #[Groups([
        'Conversation',
        'Conversation_Show',
        self::SET_CONVERSATION_INDEX,
    ])]
    protected ?UuidInterface $createdBy = null;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    #[Groups([
        'Conversation',
        'Conversation_Show',
        self::SET_CONVERSATION_INDEX,
    ])]
    protected ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups([
        'Conversation',
        'Conversation_Show',
        self::SET_CONVERSATION_INDEX,
    ])]
    protected ?string $description = null;

    #[ORM\Column(type: Types::STRING, nullable: true)]
    #[Groups([
        'Conversation',
        'Conversation_Show',
        self::SET_CONVERSATION_INDEX,
    ])]
    protected ?string $avatar = null;

    /**
     * @var Collection<int, ConversationParticipant>
     */
    #[ORM\OneToMany(mappedBy: 'conversation', targetEntity: ConversationParticipant::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups([
        'Conversation_Show',
    ])]
    private Collection $participants;

    /**
     * @var Collection<int, Message>
     */
    #[ORM\OneToMany(mappedBy: 'conversation', targetEntity: Message::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    #[Groups([
        'Conversation_Show',
    ])]
    private Collection $messages;

    /**
     * @throws Throwable
     */
    public function __construct()
    {
        $this->id = $this->createUuid();
        $this->participants = new ArrayCollection();
        $this->messages = new ArrayCollection();
        $this->type = ConversationType::DIRECT;
    }

    public function __toString(): string
    {
        return $this->getTitle() ?? $this->getId();
    }

    public function getId(): string
    {
        return $this->id->toString();
    }

    public function getChat(): ?Chat
    {
        return $this->chat;
    }

    public function setChat(?Chat $chat): self
    {
        $this->chat = $chat;

        return $this;
    }

    public function getType(): ConversationType
    {
        return $this->type;
    }

    public function setType(ConversationType $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getCreatedBy(): ?UuidInterface
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?UuidInterface $createdBy): self
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    public function setAvatar(?string $avatar): self
    {
        $this->avatar = $avatar;

        return $this;
    }

    /**
     * @return Collection<int, ConversationParticipant>
     */
    public function getParticipants(): Collection
    {
        return $this->participants;
    }

    public function addParticipant(ConversationParticipant $participant): self
    {
        if (!$this->participants->contains($participant)) {
            $this->participants->add($participant);
            $participant->setConversation($this);
        }

        return $this;
    }

    public function removeParticipant(ConversationParticipant $participant): self
    {
        if ($this->participants->removeElement($participant)) {
            if ($participant->getConversation() === $this) {
                $participant->setConversation(null);
            }
        }

        return $this;
    }

    public function isParticipant(UuidInterface $userId): bool
    {
        foreach ($this->participants as $participant) {
            if ($participant->getUserId()->equals($userId)) {
                return true;
            }
        }

        return false;
    }

    public function getParticipant(UuidInterface $userId): ?ConversationParticipant
    {
        foreach ($this->participants as $participant) {
            if ($participant->getUserId()->equals($userId)) {
                return $participant;
            }
        }

        return null;
    }

    /**
     * @return Collection<int, Message>
     */
    public function getMessages(): Collection
    {
        return $this->messages;
    }

    public function addMessage(Message $message): self
    {
        if (!$this->messages->contains($message)) {
            $this->messages->add($message);
            $message->setConversation($this);
        }

        return $this;
    }

    public function removeMessage(Message $message): self
    {
        if ($this->messages->removeElement($message)) {
            if ($message->getConversation() === $this) {
                $message->setConversation(null);
            }
        }

        return $this;
    }

    public function isDirect(): bool
    {
        return $this->type === ConversationType::DIRECT;
    }

    public function isGroup(): bool
    {
        return $this->type === ConversationType::GROUP;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->getId(),
            'chatId' => $this->getChat()?->getId(),
            'type' => $this->getType()->value,
            'title' => $this->getTitle(),
            'description' => $this->getDescription(),
            'avatar' => $this->getAvatar(),
            'createdBy' => $this->getCreatedBy()?->toString(),
            'participants' => array_map(
                fn (ConversationParticipant $p) => $p->toArray(),
                $this->getParticipants()->toArray()
            ),
            'messagesCount' => $this->getMessages()->count(),
            'createdAt' => $this->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updatedAt' => $this->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}
