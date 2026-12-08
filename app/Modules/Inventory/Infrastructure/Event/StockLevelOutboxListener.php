<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Event;

use App\Modules\Inventory\Api\Event\OutOfStock;
use App\Modules\Inventory\Api\Event\StockLow;
use App\Shared\Application\Event\DomainEventListener;
use App\Shared\Application\Outbox\OutboxWriter;
use App\Shared\Domain\Event\DomainEvent;

/** Persists stock-level domain events in the transactional integration outbox. */
final readonly class StockLevelOutboxListener implements DomainEventListener
{
    public function __construct(private OutboxWriter $outboxWriter) {}

    public function supports(DomainEvent $event): bool
    {
        return $event instanceof StockLow || $event instanceof OutOfStock;
    }

    public function handle(DomainEvent $event): void
    {
        if ($event instanceof StockLow) {
            $this->outboxWriter->record('inventory.stock_low', [
                'variantId' => $event->variantId,
                'availableQuantity' => $event->availableQuantity->toDecimalString(),
                'threshold' => $event->threshold->toDecimalString(),
            ]);
            return;
        }

        if ($event instanceof OutOfStock) {
            $this->outboxWriter->record('inventory.out_of_stock', [
                'variantId' => $event->variantId,
            ]);
        }
    }
}
