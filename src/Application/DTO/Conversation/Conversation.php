<?php

declare(strict_types=1);

namespace App\Application\DTO\Conversation;

use App\Domain\Entity\Conversation as Entity;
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
 * @package App\Application\DTO\Conversation
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 *
 * @method self|RestDtoInterface get(string $id)
 * @method self|RestDtoInterface patch(RestDtoInterface $dto)
 * @method Entity|EntityInterface update(EntityInterface $entity)
 */
class Conversation extends RestDto
{
    #[Assert\NotBlank]
    #[Assert\Uuid]
    protected ?UuidInterface $userId = null;

    #[Assert\Length(max: 255)]
    protected ?string $title = null;

    protected ?DateTimeImmutable $createdAt = null;

    protected ?DateTimeImmutable $updatedAt = null;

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

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): self
    {
        $this->setVisited('title');
        $this->title = $title;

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

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(DateTimeInterface|string|null $updatedAt): self
    {
        $this->setVisited('updatedAt');

        if ($updatedAt === null) {
            $this->updatedAt = null;

            return $this;
        }

        if (is_string($updatedAt)) {
            $updatedAt = new DateTimeImmutable($updatedAt);
        }

        $this->updatedAt = DateTimeImmutable::createFromInterface($updatedAt);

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
            $this->title = $entity->getTitle();
            $this->createdAt = $entity->getCreatedAt();
            $this->updatedAt = $entity->getUpdatedAt();
        }

        return $this;
    }
}
