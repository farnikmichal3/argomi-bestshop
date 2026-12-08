<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Inventory\Api\Dto\StockMovementReason;
use App\Modules\Inventory\Api\InvalidStockMovementException;
use App\Modules\Inventory\Api\StockMovementWriter;
use App\Shared\Application\Transaction\Transaction;
use App\Shared\Domain\Quantity\Quantity;

final readonly class StockMovementService implements StockMovementWriter
{
    public function __construct(
        private StockMovementRepository $repository,
        private Transaction $transaction,
    ) {}

    public function setLowStockThreshold(int $variantId, Quantity $threshold): void
    {
        if ($variantId < 1 || $threshold->milliUnits < 0) {
            throw new InvalidStockMovementException('Limit nízkého skladu vyžaduje kladné ID varianty a nezáporné množství.');
        }

        $this->transaction->run(fn() => $this->repository->setLowStockThreshold($variantId, $threshold));
    }

    public function record(
        int $variantId,
        Quantity $delta,
        StockMovementReason $reason,
        int $adminUserId,
        ?string $note,
    ): void {
        if ($variantId < 1 || $adminUserId < 1 || $delta->isZero()) {
            throw new InvalidStockMovementException('Skladový pohyb vyžaduje kladné ID varianty, aktivního administrátora a nenulovou změnu množství.');
        }

        if ($reason !== StockMovementReason::Adjustment && $delta->milliUnits <= 0) {
            throw new InvalidStockMovementException('Příjem a vratka musí mít kladné množství.');
        }

        if ($note !== null && (mb_strlen($note) > 255 || trim($note) === '')) {
            throw new InvalidStockMovementException('Poznámka musí být neprázdná a nesmí překročit 255 znaků.');
        }

        $this->transaction->run(fn() => $this->repository->record(
            $variantId,
            $delta,
            $reason,
            $adminUserId,
            $note,
        ));
    }
}
