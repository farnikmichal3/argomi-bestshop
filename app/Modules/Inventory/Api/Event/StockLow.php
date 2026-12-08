<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Api\Event;

use App\Shared\Domain\Event\DomainEvent;
use App\Shared\Domain\Quantity\Quantity;
use InvalidArgumentException;

/** Signals that available physical stock crossed the configured low-stock threshold. */
final readonly class StockLow implements DomainEvent
{
    public function __construct(
        public int $variantId,
        public Quantity $availableQuantity,
        public Quantity $threshold,
    ) {
        if ($variantId < 1 || $availableQuantity->milliUnits <= 0 || $threshold->milliUnits <= 0
            || $availableQuantity->compareTo($threshold) > 0) {
            throw new InvalidArgumentException('Událost StockLow vyžaduje platnou variantu a dostupné množství nad nulou, nejvýše na limitu.');
        }
    }
}
