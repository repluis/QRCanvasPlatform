<?php

namespace Src\Pages\Domain\Entities;

use Src\Pages\Domain\Exceptions\PageNotFoundException;
use Src\Shared\Domain\Entity;

class Page extends Entity
{
    public function __construct(
        ?int $id = null,
        private string $title = 'Sin título',
        private array $elements = [],
        private ?array $canvases = null,
        private string $background = '#ffffff',
        private bool $status = true,
        private ?string $slug = null,
        private ?string $uuid = null,
        private ?int $userId = null,
        private mixed $createdAt = null,
        private mixed $updatedAt = null,
    ) {
        parent::__construct($id);
    }

    /**
     * A page owned by someone else is reported as "not found" (404), never 403.
     */
    public function assertOwnedBy(int $userId): void
    {
        if ($this->userId !== $userId) {
            throw new PageNotFoundException;
        }
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getElements(): array
    {
        return $this->elements;
    }

    public function getCanvases(): array
    {
        return $this->canvases ?? [];
    }

    public function hasCanvases(): bool
    {
        return ! empty($this->canvases);
    }

    public function getBackground(): string
    {
        return $this->background;
    }

    public function getSlug(): string
    {
        return $this->slug ?? 'page-'.$this->getId();
    }

    public function getUuid(): ?string
    {
        return $this->uuid;
    }

    public function getUserId(): ?int
    {
        return $this->userId;
    }

    public function getCreatedAt(): mixed
    {
        return $this->createdAt;
    }

    public function getStatus(): bool
    {
        return $this->status;
    }

    public function isPublished(): bool
    {
        return $this->status;
    }

    public function getUpdatedAt(): mixed
    {
        return $this->updatedAt;
    }
}
