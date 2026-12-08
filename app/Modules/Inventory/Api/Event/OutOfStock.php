<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api\Event;

use App\Shared\Domain\Event\DomainEvent;
use InvalidArgumentException;

/** Signals that a non-backorder variant has no physically available stock. */
final readonly class OutOfStock implements DomainEvent
{
    public function __construct(
        public int $variantId,
    ) {
        if ($variantId < 1) {
            throw new InvalidArgumentException('Událost OutOfStock vyžaduje kladné ID varianty.');
        }
    }
}
