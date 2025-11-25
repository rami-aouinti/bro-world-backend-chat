<?php

declare(strict_types=1);

namespace App\Application\DTO\Message;

use App\Domain\Entity\Conversation;
use App\Domain\Entity\Message as Entity;
use Bro\WorldCoreBundle\Application\DTO\Interfaces\RestDtoInterface;
use Bro\WorldCoreBundle\Application\DTO\RestDto;
use Bro\WorldCoreBundle\Domain\Entity\Interfaces\EntityInterface;
use DateTimeImmutable;
use DateTimeInterface;
use Override;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Validator\Constraints as Assert;

use function is_string;

/**
 * @package App\Application\DTO\Message
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 *
 * @method self|RestDtoInterface get(string $id)
 * @method self|RestDtoInterface patch(RestDtoInterface $dto)
 * @method Entity|EntityInterface update(EntityInterface $entity)
 */
class Message extends RestDto
{
    #[Assert\NotBlank]
    #[Assert\Uuid]
    protected ?UuidInterface $userId = null;

    protected ?Conversation $conversation = null;

    #[Assert\NotBlank(message: 'message.blank_content')]
    #[Assert\Length(min: 1, minMessage: 'message.too_short_content')]
    protected ?string $content = null;

    #[Assert\NotBlank]
    #[Assert\Choice(choices: [Entity::ROLE_USER, Entity::ROLE_ASSISTANT, Entity::ROLE_SYSTEM])]
    protected ?string $role = null;

    protected ?array $metadata = null;

    protected ?DateTimeImmutable $createdAt = null;

    public function getUserId(): ?UuidInterface
    {
        return $this->userId;
    }

    public function setUserId(UuidInterface|string|null $userId): self
    {
        $this->setVisited('userId');
        if (is_string($userId)) {
            $userId = $userId === '' ? null : Uuid::fromString($userId);
        }

        $this->userId = $userId;

        return $this;
    }

    public function getConversation(): ?Conversation
    {
        return $this->conversation;
    }

    public function setConversation(?Conversation $conversation): self
    {
        $this->setVisited('conversation');
        $this->conversation = $conversation;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(?string $content): self
    {
        $this->setVisited('content');
        $this->content = $content;

        return $this;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(?string $role): self
    {
        $this->setVisited('role');
        $this->role = $role;

        return $this;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): self
    {
        $this->setVisited('metadata');
        $this->metadata = $metadata;

        return $this;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTimeInterface|string|null $createdAt): self
    {
        $this->setVisited('createdAt');

        if ($createdAt === null) {
            $this->createdAt = null;

            return $this;
        }

        if (is_string($createdAt)) {
            $createdAt = new DateTimeImmutable($createdAt);
        }

        $this->createdAt = DateTimeImmutable::createFromInterface($createdAt);

        return $this;
    }

    /**
     * {@inheritdoc}
     *
     * @param EntityInterface|Entity $entity
     */
    #[Override]
    public function load(EntityInterface $entity): self
    {
        if ($entity instanceof Entity) {
            $this->id = $entity->getId();
            $this->userId = $entity->getUserId();
            $this->conversation = $entity->getConversation();
            $this->content = $entity->getContent();
            $this->role = $entity->getRole();
            $this->metadata = $entity->getMetadata();
            $this->createdAt = $entity->getCreatedAt();
        }

        return $this;
    }
}
