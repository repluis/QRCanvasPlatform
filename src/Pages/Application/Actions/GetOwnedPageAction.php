<?php

declare(strict_types=1);

namespace Src\Pages\Application\Actions;

use Src\Pages\Domain\Entities\Page;
use Src\Pages\Domain\Exceptions\PageNotFoundException;
use Src\Pages\Domain\Repositories\PageRepositoryInterface;

final class GetOwnedPageAction
{
    public function __construct(
        private readonly PageRepositoryInterface $pageRepository,
    ) {}

    public function execute(string $uuid, int $userId): Page
    {
        $page = $this->pageRepository->findByUuid($uuid) ?? throw new PageNotFoundException;
        $page->assertOwnedBy($userId);

        return $page;
    }
}
