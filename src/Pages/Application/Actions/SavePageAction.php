<?php

namespace Src\Pages\Application\Actions;

use Src\Pages\Application\DTO\SavePageDTO;
use Src\Pages\Domain\Entities\Page;
use Src\Pages\Domain\Exceptions\PageNotFoundException;
use Src\Pages\Domain\Repositories\PageRepositoryInterface;

class SavePageAction
{
    public function __construct(
        private readonly PageRepositoryInterface $pageRepository
    ) {}

    public function execute(SavePageDTO $dto): Page
    {
        if ($dto->id === null) {
            return $this->pageRepository->save(new Page(
                title: $dto->title,
                elements: $dto->elements,
                canvases: $dto->canvases,
                background: $dto->background,
                slug: $dto->slug,
                userId: $dto->userId,
            ));
        }

        $existing = $this->pageRepository->findById($dto->id) ?? throw new PageNotFoundException;
        $existing->assertOwnedBy($dto->userId);

        // Owner, uuid and status are never taken from the request on update.
        return $this->pageRepository->save(new Page(
            id: $existing->getId(),
            title: $dto->title,
            elements: $dto->elements,
            canvases: $dto->canvases,
            background: $dto->background,
            status: $existing->getStatus(),
            slug: $dto->slug,
            uuid: $existing->getUuid(),
            userId: $existing->getUserId(),
        ));
    }
}
