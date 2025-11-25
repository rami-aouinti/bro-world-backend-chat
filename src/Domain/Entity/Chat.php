<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use Bro\WorldCoreBundle\Domain\Entity\Interfaces\EntityInterface;
use Bro\WorldCoreBundle\Domain\Entity\Traits\Timestampable;
use Bro\WorldCoreBundle\Domain\Entity\Traits\Uuid;
use Bro\WorldCoreBundle\Domain\Entity\Traits\WorkplaceTrait;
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
#[ORM\Table(name: 'chats')]
class Chat implements EntityInterface, Stringable
{
    use Timestampable;
    use Uuid;
    use WorkplaceTrait;

    final public const string SET_CHAT_INDEX = 'set.ChatIndex';

    /**
     * Unique Chat ID
     */
    #[ORM\Id]
    #[ORM\Column(
        name: 'id',
        type: UuidBinaryOrderedTimeType::NAME,
        unique: true,
        nullable: false,
    )]
    #[Groups([
        'Chat',
        'Chat.id',
        'Chat_Show',
        self::SET_CHAT_INDEX,
    ])]
    private UuidInterface $id;

    #[ORM\Column(type: Types::STRING, length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    #[Groups([
        'Chat',
        'Chat_Show',
        self::SET_CHAT_INDEX,
    ])]
    protected string $name;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups([
        'Chat',
        'Chat_Show',
        self::SET_CHAT_INDEX,
    ])]
    protected ?string $description = null;

    #[ORM\Column(type: Types::STRING, nullable: true)]
    #[Groups([
        'Chat',
        'Chat_Show',
        self::SET_CHAT_INDEX,
    ])]
    protected ?string $avatar = null;

    #[ORM\Column(type: Types::BOOLEAN)]
    #[Groups([
        'Chat',
        'Chat_Show',
        self::SET_CHAT_INDEX,
    ])]
    protected bool $isActive = true;

    /**
     * @var Collection<int, Conversation>
     */
    #[ORM\OneToMany(mappedBy: 'chat', targetEntity: Conversation::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['updatedAt' => 'DESC'])]
    #[Groups([
        'Chat_Show',
    ])]
    private Collection $conversations;

    /**
     * @throws Throwable
     */
    public function __construct()
    {
        $this->id = $this->createUuid();
        $this->conversations = new ArrayCollection();
        $this->isActive = true;
    }

    public function __toString(): string
    {
        return $this->getName();
    }

    public function getId(): string
    {
        return $this->id->toString();
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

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

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;

        return $this;
    }

    /**
     * @return Collection<int, Conversation>
     */
    public function getConversations(): Collection
    {
        return $this->conversations;
    }

    public function addConversation(Conversation $conversation): self
    {
        if (!$this->conversations->contains($conversation)) {
            $this->conversations->add($conversation);
            $conversation->setChat($this);
        }

        return $this;
    }

    public function removeConversation(Conversation $conversation): self
    {
        if ($this->conversations->removeElement($conversation)) {
            if ($conversation->getChat() === $this) {
                $conversation->setChat(null);
            }
        }

        return $this;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->getId(),
            'workplaceId' => $this->getWorkplace()?->toString(),
            'name' => $this->getName(),
            'description' => $this->getDescription(),
            'avatar' => $this->getAvatar(),
            'isActive' => $this->isActive(),
            'conversationsCount' => $this->getConversations()->count(),
            'createdAt' => $this->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updatedAt' => $this->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}
