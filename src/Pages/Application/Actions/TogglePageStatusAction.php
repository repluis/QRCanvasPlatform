<?php

namespace Src\Pages\Application\Actions;

use Src\Pages\Domain\Entities\Page;
use Src\Pages\Domain\Exceptions\PageNotFoundException;
use Src\Pages\Domain\Repositories\PageRepositoryInterface;

class TogglePageStatusAction
{
    public function __construct(
        private readonly PageRepositoryInterface $pageRepository
    ) {}

    public function execute(int $pageId, int $userId): Page
    {
        $page = $this->pageRepository->findById($pageId) ?? throw new PageNotFoundException;
        $page->assertOwnedBy($userId);

        return $this->pageRepository->toggleStatus($pageId, $userId);
    }
}
