<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Persistence;

use App\Modules\Inventory\Api\Dto\StockMovementReason;
use App\Modules\Inventory\Api\InvalidStockMovementException;
use App\Modules\Inventory\Application\StockMovementRepository;
use App\Shared\Domain\Quantity\Quantity;
use DateTimeImmutable;
use DateTimeZone;
use Nette\Database\Explorer;
use UnexpectedValueException;

final readonly class DatabaseStockMovementRepository implements StockMovementRepository
{
    public function __construct(private Explorer $database) {}

    public function record(int $variantId, Quantity $delta, StockMovementReason $reason, ?string $note): void
    {
        // Zámek serializuje souběžné pohyby stejné varianty.
        $stock = $this->database->query(
            'SELECT id, track_stock, CAST(quantity_on_hand AS CHAR) AS quantity_on_hand, '
            . 'CAST(quantity_reserved AS CHAR) AS quantity_reserved '
            . 'FROM stock_item WHERE product_variant_id = ? FOR UPDATE',
            $variantId,
        )->fetch();

        if ($stock === null || !in_array($stock->track_stock, [1, '1', true], true)) {
            throw new InvalidStockMovementException('Varianta nemá aktivní skladovou evidenci.');
        }

        $onHand = Quantity::fromDecimal($this->decimal($stock->quantity_on_hand));
        $reserved = Quantity::fromDecimal($this->decimal($stock->quantity_reserved));
        $newOnHand = $onHand->add($delta);

        // Ani u backorderu nesmí fyzický stav klesnout pod rezervované množství.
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
            'reference_type' => null,
            'reference_id' => null,
            'note' => $note,
            'created_at' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s'),
        ]);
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
}
