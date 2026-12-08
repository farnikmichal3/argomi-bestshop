<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Persistence;

use App\Modules\Inventory\Api\Dto\StockMovementReason;
use App\Modules\Inventory\Api\Event\OutOfStock;
use App\Modules\Inventory\Api\Event\StockLow;
use App\Modules\Inventory\Api\InvalidStockMovementException;
use App\Modules\Inventory\Application\StockMovementRepository;
use App\Shared\Application\Event\EventDispatcher;
use App\Shared\Domain\Quantity\Quantity;
use DateTimeImmutable;
use DateTimeZone;
use Nette\Database\Explorer;
use UnexpectedValueException;

final readonly class DatabaseStockMovementRepository implements StockMovementRepository
{
    public function __construct(
        private Explorer $database,
        private EventDispatcher $eventDispatcher,
    ) {}

    public function record(
        int $variantId,
        Quantity $delta,
        StockMovementReason $reason,
        int $adminUserId,
        ?string $note,
    ): void {
        $admin = $this->database->table('admin_user')
            ->where('id', $adminUserId)
            ->where('status', 'active')
            ->fetch();

        if ($admin === null) {
            throw new InvalidStockMovementException('Skladový pohyb vyžaduje existujícího aktivního administrátora.');
        }

        // Zámek serializuje souběžné pohyby stejné varianty.
        $stock = $this->database->query(
            'SELECT id, track_stock, allow_backorder, CAST(low_stock_threshold AS CHAR) AS low_stock_threshold, '
            . 'CAST(quantity_on_hand AS CHAR) AS quantity_on_hand, '
            . 'CAST(quantity_reserved AS CHAR) AS quantity_reserved '
            . 'FROM stock_item WHERE product_variant_id = ? FOR UPDATE',
            $variantId,
        )->fetch();

        if ($stock === null || !$this->boolean($stock->track_stock, 'stock_item.track_stock')) {
            throw new InvalidStockMovementException('Varianta nemá aktivní skladovou evidenci.');
        }

        $onHand = Quantity::fromDecimal($this->decimal($stock->quantity_on_hand));
        $reserved = Quantity::fromDecimal($this->decimal($stock->quantity_reserved));
        $threshold = Quantity::fromDecimal($this->decimal($stock->low_stock_threshold));
        $allowBackorder = $this->boolean($stock->allow_backorder, 'stock_item.allow_backorder');
        $availableBefore = $onHand->subtract($reserved);
        $newOnHand = $onHand->add($delta);

        if ($newOnHand->milliUnits < 0 || $newOnHand->compareTo($reserved) < 0) {
            throw new InvalidStockMovementException('Pohyb by snížil fyzický sklad pod rezervované množství.');
        }

        $this->database->table('stock_item')
            ->where('id', $this->integer($stock->id))
            ->update(['quantity_on_hand' => $newOnHand->toDecimalString()]);

        $this->database->table('stock_movement')->insert([
            'product_variant_id' => $variantId,
            'delta' => $delta->toDecimalString(),
            'reason' => $reason->value,
            'actor_type' => 'admin',
            'admin_user_id' => $adminUserId,
            'reference_type' => null,
            'reference_id' => null,
            'note' => $note,
            'created_at' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'),
        ]);

        $this->dispatchStockLevelTransition(
            $variantId,
            $availableBefore,
            $newOnHand->subtract($reserved),
            $threshold,
            $allowBackorder,
        );
    }

    public function setLowStockThreshold(int $variantId, Quantity $threshold): void
    {
        $stock = $this->database->query(
            'SELECT id, track_stock, CAST(low_stock_threshold AS CHAR) AS low_stock_threshold, '
            . 'CAST(quantity_on_hand AS CHAR) AS quantity_on_hand, '
            . 'CAST(quantity_reserved AS CHAR) AS quantity_reserved '
            . 'FROM stock_item WHERE product_variant_id = ? FOR UPDATE',
            $variantId,
        )->fetch();

        if ($stock === null || !$this->boolean($stock->track_stock, 'stock_item.track_stock')) {
            throw new InvalidStockMovementException('Varianta nemá aktivní skladovou evidenci.');
        }

        $previousThreshold = Quantity::fromDecimal($this->decimal($stock->low_stock_threshold));
        $onHand = Quantity::fromDecimal($this->decimal($stock->quantity_on_hand));
        $reserved = Quantity::fromDecimal($this->decimal($stock->quantity_reserved));
        $available = $onHand->subtract($reserved);
        $this->database->table('stock_item')
            ->where('id', $this->integer($stock->id))
            ->update(['low_stock_threshold' => $threshold->toDecimalString()]);

        if ($threshold->milliUnits > 0
            && $available->milliUnits > 0
            && $available->compareTo($previousThreshold) > 0
            && $available->compareTo($threshold) <= 0
        ) {
            $this->eventDispatcher->dispatch(new StockLow($variantId, $available, $threshold));
        }
    }

    private function dispatchStockLevelTransition(
        int $variantId,
        Quantity $availableBefore,
        Quantity $availableAfter,
        Quantity $threshold,
        bool $allowBackorder,
    ): void {
        if ($availableBefore->milliUnits > 0 && $availableAfter->isZero() && !$allowBackorder) {
            $this->eventDispatcher->dispatch(new OutOfStock($variantId));
            return;
        }

        if ($threshold->milliUnits > 0
            && $availableBefore->compareTo($threshold) > 0
            && $availableAfter->milliUnits > 0
            && $availableAfter->compareTo($threshold) <= 0
        ) {
            $this->eventDispatcher->dispatch(new StockLow($variantId, $availableAfter, $threshold));
        }
    }

    private function integer(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/\A\d+\z/', $value) === 1) {
            return (int) $value;
        }

        throw new UnexpectedValueException('Neplatné ID skladového záznamu.');
    }

    private function decimal(mixed $value): string
    {
        if (is_string($value) || is_int($value)) {
            return (string) $value;
        }

        throw new UnexpectedValueException('Neplatné desetinné množství skladu.');
    }

    private function boolean(mixed $value, string $field): bool
    {
        if (in_array($value, [0, 1, '0', '1'], true)) {
            return (bool) $value;
        }

        throw new UnexpectedValueException(sprintf('Neplatná logická hodnota v %s.', $field));
    }
}
