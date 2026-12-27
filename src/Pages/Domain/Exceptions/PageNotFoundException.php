<?php

declare(strict_types=1);

namespace Src\Pages\Domain\Exceptions;

/**
 * Thrown when a page does not exist OR belongs to another user.
 * Both cases map to 404 so we never reveal that someone else's page exists.
 */
final class PageNotFoundException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Page not found');
    }
}
