<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Persistence;

use App\Modules\Inventory\Api\InsufficientStockException;
use App\Modules\Inventory\Api\ReservationNotFoundException;
use App\Modules\Inventory\Api\StockNotReservableException;
use App\Modules\Inventory\Application\StockReservationRepository;
use App\Modules\Inventory\Api\Event\OutOfStock;
use App\Modules\Inventory\Api\Event\StockLow;
use App\Shared\Application\Event\EventDispatcher;
use App\Shared\Domain\PublicId\PublicId;
use App\Shared\Domain\Quantity\Quantity;
use DateTimeImmutable;
use DateTimeInterface;
use Nette\Database\Explorer;
use LogicException;
use UnexpectedValueException;

final readonly class DatabaseStockReservationRepository implements StockReservationRepository
{
    public function __construct(
        private Explorer $database,
        private EventDispatcher $eventDispatcher,
    ) {}

    public function create(
        int $variantId,
        PublicId $publicId,
        Quantity $quantity,
        DateTimeImmutable $expiresAt,
        DateTimeImmutable $now,
    ): void {
        // Zámek řádku skladu serializuje souběžné rezervace stejné varianty.
        $stock = $this->database->query(
            'SELECT si.id, si.track_stock, si.allow_backorder, si.low_stock_threshold, '
            . 'CAST(si.quantity_on_hand AS CHAR) AS quantity_on_hand, '
            . 'CAST(si.quantity_reserved AS CHAR) AS quantity_reserved, pv.is_active '
            . 'FROM stock_item si '
            . 'INNER JOIN product_variant pv ON pv.id = si.product_variant_id '
            . 'WHERE si.product_variant_id = ? FOR UPDATE',
            $variantId,
        )->fetch();

        if ($stock === null || !$this->boolean($stock->track_stock, 'stock_item.track_stock')
            || !$this->boolean($stock->is_active, 'product_variant.is_active')
        ) {
            throw StockNotReservableException::forVariant($variantId);
        }

        $onHand = Quantity::fromDecimal($this->decimal($stock->quantity_on_hand, 'stock_item.quantity_on_hand'));
        $reserved = Quantity::fromDecimal($this->decimal($stock->quantity_reserved, 'stock_item.quantity_reserved'));
        $available = $onHand->subtract($reserved);
        $threshold = Quantity::fromDecimal($this->decimal($stock->low_stock_threshold, 'stock_item.low_stock_threshold'));
        $allowBackorder = $this->boolean($stock->allow_backorder, 'stock_item.allow_backorder');
        $threshold = Quantity::fromDecimal($this->decimal($stock->low_stock_threshold, 'stock_item.low_stock_threshold'));
        $allowBackorder = $this->boolean($stock->allow_backorder, 'stock_item.allow_backorder');

        if ($available->compareTo($quantity) < 0) {
            throw InsufficientStockException::forVariant($variantId);
        }

        $newReserved = $reserved->add($quantity);
        $this->database->table('stock_item')
            ->where('id', $this->integer($stock->id, 'stock_item.id'))
            ->update(['quantity_reserved' => $newReserved->toDecimalString()]);

        $this->database->table('stock_reservation')->insert([
            'public_id' => $publicId->toString(),
            'product_variant_id' => $variantId,
            'quantity' => $quantity->toDecimalString(),
            'status' => 'active',
            'expires_at' => $this->format($expiresAt),
            'created_at' => $this->format($now),
            'finished_at' => null,
        ]);

        $this->dispatchStockLevelTransition(
            $variantId,
            $available,
            $onHand->subtract($newReserved),
            $threshold,
            $allowBackorder,
        );
    }

    public function release(string $publicId, DateTimeImmutable $now): bool
    {
        $reservation = $this->database->query(
            'SELECT id, product_variant_id, CAST(quantity AS CHAR) AS quantity, status, expires_at '
            . 'FROM stock_reservation WHERE public_id = ? FOR UPDATE',
            $publicId,
        )->fetch();

        if ($reservation === null) {
            throw ReservationNotFoundException::forPublicId($publicId);
        }

        if ($reservation->status !== 'active') {
            return false;
        }

        $variantId = $this->integer($reservation->product_variant_id, 'stock_reservation.product_variant_id');
        $quantity = Quantity::fromDecimal($this->decimal($reservation->quantity, 'stock_reservation.quantity'));
        $stock = $this->database->query(
            'SELECT id, allow_backorder, low_stock_threshold, '
            . 'CAST(quantity_on_hand AS CHAR) AS quantity_on_hand, '
            . 'CAST(quantity_reserved AS CHAR) AS quantity_reserved '
            . 'FROM stock_item WHERE product_variant_id = ? FOR UPDATE',
            $variantId,
        )->fetch();

        if ($stock === null) {
            throw new LogicException('Aktivní rezervace odkazuje na neexistující skladový záznam.');
        }

        $reserved = Quantity::fromDecimal($this->decimal($stock->quantity_reserved, 'stock_item.quantity_reserved'));
        $onHand = Quantity::fromDecimal($this->decimal($stock->quantity_on_hand, 'stock_item.quantity_on_hand'));
        $threshold = Quantity::fromDecimal($this->decimal($stock->low_stock_threshold, 'stock_item.low_stock_threshold'));
        $allowBackorder = $this->boolean($stock->allow_backorder, 'stock_item.allow_backorder');
        $availableBefore = $onHand->subtract($reserved);
        if ($reserved->compareTo($quantity) < 0) {
            throw new LogicException('Souhrn rezervací je nižší než množství právě uvolňované rezervace.');
        }

        $this->database->table('stock_item')
            ->where('id', $this->integer($stock->id, 'stock_item.id'))
            ->update(['quantity_reserved' => $reserved->subtract($quantity)->toDecimalString()]);

        $status = strcmp($this->dateTimeText($reservation->expires_at, 'stock_reservation.expires_at'), $this->format($now)) <= 0 ? 'expired' : 'released';
        $this->database->table('stock_reservation')
            ->where('id', $this->integer($reservation->id, 'stock_reservation.id'))
            ->where('status', 'active')
            ->update([
                'status' => $status,
                'finished_at' => $this->format($now),
            ]);

        $this->dispatchStockLevelTransition(
            $variantId,
            $availableBefore,
            $onHand->subtract($reserved->subtract($quantity)),
            $threshold,
            $allowBackorder,
        );

        return true;
    }

    public function consumeForOrderItem(string $publicId, int $orderItemId, DateTimeImmutable $now): bool
    {
        $orderItem = $this->database->query(
            'SELECT i.id, i.product_variant_id, CAST(i.quantity AS CHAR) AS quantity, '
            . 'o.placed_at, o.is_demo '
            . 'FROM shop_order_item i '
            . 'INNER JOIN shop_order o ON o.id = i.shop_order_id '
            . 'WHERE i.id = ? FOR UPDATE',
            $orderItemId,
        )->fetch();

        if ($orderItem === null || $orderItem->placed_at === null
            || $this->boolean($orderItem->is_demo, 'shop_order.is_demo')
            || $orderItem->product_variant_id === null
        ) {
            throw new LogicException('Sklad lze odepsat pouze pro položku umístěné živé objednávky s variantou.');
        }

        $existing = $this->database->query(
            'SELECT public_id FROM stock_reservation WHERE shop_order_item_id = ? FOR UPDATE',
            $orderItemId,
        )->fetch();

        if ($existing !== null) {
            return false;
        }

        $reservation = $this->database->query(
            'SELECT id, product_variant_id, CAST(quantity AS CHAR) AS quantity, status, expires_at '
            . 'FROM stock_reservation WHERE public_id = ? FOR UPDATE',
            $publicId,
        )->fetch();

        if ($reservation === null) {
            throw ReservationNotFoundException::forPublicId($publicId);
        }

        if ($reservation->status !== 'active') {
            return false;
        }

        $variantId = $this->integer($reservation->product_variant_id, 'stock_reservation.product_variant_id');
        $quantity = Quantity::fromDecimal($this->decimal($reservation->quantity, 'stock_reservation.quantity'));
        $orderQuantity = Quantity::fromDecimal($this->decimal($orderItem->quantity, 'shop_order_item.quantity'));

        if ($variantId !== $this->integer($orderItem->product_variant_id, 'shop_order_item.product_variant_id')
            || $quantity->compareTo($orderQuantity) !== 0
        ) {
            throw new LogicException('Rezervace neodpovídá variantě nebo množství položky objednávky.');
        }

        $stock = $this->database->query(
            'SELECT id, CAST(quantity_on_hand AS CHAR) AS quantity_on_hand, '
            . 'CAST(quantity_reserved AS CHAR) AS quantity_reserved '
            . 'FROM stock_item WHERE product_variant_id = ? FOR UPDATE',
            $variantId,
        )->fetch();

        if ($stock === null) {
            throw new LogicException('Aktivní rezervace odkazuje na neexistující skladový záznam.');
        }

        $onHand = Quantity::fromDecimal($this->decimal($stock->quantity_on_hand, 'stock_item.quantity_on_hand'));
        $reserved = Quantity::fromDecimal($this->decimal($stock->quantity_reserved, 'stock_item.quantity_reserved'));

        if ($reserved->compareTo($quantity) < 0 || $onHand->compareTo($quantity) < 0) {
            throw new LogicException('Fyzický sklad nebo souhrn rezervací neodpovídá aktivní rezervaci.');
        }

        if (strcmp($this->dateTimeText($reservation->expires_at, 'stock_reservation.expires_at'), $this->format($now)) <= 0) {
            $this->database->table('stock_item')
                ->where('id', $this->integer($stock->id, 'stock_item.id'))
                ->update(['quantity_reserved' => $reserved->subtract($quantity)->toDecimalString()]);
            $this->database->table('stock_reservation')
                ->where('id', $this->integer($reservation->id, 'stock_reservation.id'))
                ->where('status', 'active')
                ->update(['status' => 'expired', 'finished_at' => $this->format($now)]);

            return false;
        }

        $this->database->table('stock_item')
            ->where('id', $this->integer($stock->id, 'stock_item.id'))
            ->update([
                'quantity_on_hand' => $onHand->subtract($quantity)->toDecimalString(),
                'quantity_reserved' => $reserved->subtract($quantity)->toDecimalString(),
            ]);

        $this->database->table('stock_reservation')
            ->where('id', $this->integer($reservation->id, 'stock_reservation.id'))
            ->where('status', 'active')
            ->update([
                'status' => 'consumed',
                'shop_order_item_id' => $orderItemId,
                'finished_at' => $this->format($now),
            ]);

        $this->database->table('stock_movement')->insert([
            'product_variant_id' => $variantId,
            'delta' => '-' . $quantity->toDecimalString(),
            'reason' => 'sale',
            'reference_type' => 'shop_order_item',
            'reference_id' => $orderItemId,
            'note' => null,
            'created_at' => $this->format($now),
        ]);

        return true;
    }

    public function expireDue(DateTimeImmutable $now, int $limit): int
    {
        $rows = $this->database->query(
            'SELECT public_id FROM stock_reservation '
            . 'WHERE status = ? AND expires_at <= ? '
            . 'ORDER BY expires_at ASC, id ASC LIMIT ?',
            'active',
            $this->format($now),
            $limit,
        )->fetchAll();

        $expired = 0;
        foreach ($rows as $row) {
            if ($this->release($this->text($row->public_id, 'stock_reservation.public_id'), $now)) {
                $expired++;
            }
        }

        return $expired;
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

    private function format(DateTimeImmutable $dateTime): string
    {
        return $dateTime->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
    }

    private function integer(mixed $value, string $field): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/\A\d+\z/', $value) === 1) {
            return (int) $value;
        }

        throw new UnexpectedValueException(sprintf('Neplatné celé číslo v %s.', $field));
    }

    private function dateTimeText(mixed $value, string $field): string
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value)
                ->setTimezone(new \DateTimeZone('UTC'))
                ->format('Y-m-d H:i:s.u');
        }

        if (is_string($value)) {
            return $value;
        }

        throw new UnexpectedValueException(sprintf('Neplatné datum v %s.', $field));
    }

    private function text(mixed $value, string $field): string
    {
        if (is_string($value)) {
            return $value;
        }

        throw new UnexpectedValueException(sprintf('Neplatný text v %s.', $field));
    }

    private function decimal(mixed $value, string $field): string
    {
        if (is_string($value) || is_int($value)) {
            return (string) $value;
        }

        throw new UnexpectedValueException(sprintf('Neplatné desetinné množství v %s.', $field));
    }

    private function boolean(mixed $value, string $field): bool
    {
        if (in_array($value, [0, 1, '0', '1'], true)) {
            return (bool) $value;
        }

        throw new UnexpectedValueException(sprintf('Neplatná logická hodnota v %s.', $field));
    }
}
