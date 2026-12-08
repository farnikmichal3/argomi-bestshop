<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Persistence;

use App\Modules\Inventory\Api\Dto\StockItemOverviewDto;
use App\Modules\Inventory\Api\Dto\StockMovementOverviewDto;
use App\Modules\Inventory\Application\InventoryAdminRepository;
use App\Shared\Domain\Quantity\Quantity;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Nette\Database\Explorer;
use UnexpectedValueException;

final readonly class DatabaseInventoryAdminRepository implements InventoryAdminRepository
{
    public function __construct(
        private Explorer $database,
    ) {}

    public function findStockOverview(string $locale): array
    {
        $rows = $this->database->query(
            'SELECT pv.id AS variant_id, pv.sku, p.code AS product_code, '
            . 'COALESCE(pt.name, p.code) AS product_name, '
            . 'si.id AS stock_item_id, si.track_stock, si.allow_backorder, '
            . 'CAST(si.quantity_on_hand AS CHAR) AS quantity_on_hand, '
            . 'CAST(si.quantity_reserved AS CHAR) AS quantity_reserved, '
            . 'CAST(si.low_stock_threshold AS CHAR) AS low_stock_threshold '
            . 'FROM product_variant pv '
            . 'INNER JOIN product p ON p.id = pv.product_id '
            . 'LEFT JOIN product_translation pt ON pt.product_id = p.id AND pt.locale = ? '
            . 'LEFT JOIN stock_item si ON si.product_variant_id = pv.id '
            . 'WHERE pv.is_active = 1 AND p.status <> ? '
            . 'ORDER BY p.id ASC, pv.sort_order ASC, pv.id ASC',
            $locale,
            'archived',
        )->fetchAll();

        $result = [];
        foreach ($rows as $row) {
            $trackStock = $row->track_stock === null
                ? false
                : $this->boolean($row->track_stock, 'stock_item.track_stock');
            $allowBackorder = $row->allow_backorder === null
                ? false
                : $this->boolean($row->allow_backorder, 'stock_item.allow_backorder');

            $onHand = $row->quantity_on_hand === null
                ? null
                : Quantity::fromDecimal($this->decimal($row->quantity_on_hand, 'stock_item.quantity_on_hand'));
            $reserved = $row->quantity_reserved === null
                ? null
                : Quantity::fromDecimal($this->decimal($row->quantity_reserved, 'stock_item.quantity_reserved'));
            $available = $onHand === null || $reserved === null
                ? null
                : $this->nonNegative($onHand->subtract($reserved));
            $threshold = $row->low_stock_threshold === null
                ? null
                : Quantity::fromDecimal($this->decimal($row->low_stock_threshold, 'stock_item.low_stock_threshold'));

            $result[] = new StockItemOverviewDto(
                $this->integer($row->variant_id, 'product_variant.id'),
                $this->string($row->product_code, 'product.code'),
                $this->string($row->product_name, 'product name'),
                $this->string($row->sku, 'product_variant.sku'),
                $row->stock_item_id !== null,
                $trackStock,
                $allowBackorder,
                $onHand,
                $reserved,
                $available,
                $threshold,
            );
        }

        return $result;
    }

    public function findMovementHistory(string $locale, ?int $variantId, int $limit): array
    {
        $sql = 'SELECT sm.id, sm.product_variant_id AS variant_id, pv.sku, '
            . 'COALESCE(pt.name, p.code) AS product_name, CAST(sm.delta AS CHAR) AS delta, '
            . 'sm.reason, sm.actor_type, au.email AS admin_email, sm.note, sm.created_at '
            . 'FROM stock_movement sm '
            . 'INNER JOIN product_variant pv ON pv.id = sm.product_variant_id '
            . 'INNER JOIN product p ON p.id = pv.product_id '
            . 'LEFT JOIN product_translation pt ON pt.product_id = p.id AND pt.locale = ? '
            . 'LEFT JOIN admin_user au ON au.id = sm.admin_user_id ';

        if ($variantId === null) {
            $rows = $this->database->query(
                $sql . 'ORDER BY sm.created_at DESC, sm.id DESC LIMIT ?',
                $locale,
                $limit,
            )->fetchAll();
        } else {
            $rows = $this->database->query(
                $sql . 'WHERE sm.product_variant_id = ? ORDER BY sm.created_at DESC, sm.id DESC LIMIT ?',
                $locale,
                $variantId,
                $limit,
            )->fetchAll();
        }

        $result = [];
        foreach ($rows as $row) {
            $result[] = new StockMovementOverviewDto(
                $this->integer($row->id, 'stock_movement.id'),
                $this->integer($row->variant_id, 'stock_movement.product_variant_id'),
                $this->string($row->sku, 'product_variant.sku'),
                $this->string($row->product_name, 'product name'),
                Quantity::fromDecimal($this->decimal($row->delta, 'stock_movement.delta')),
                $this->string($row->reason, 'stock_movement.reason'),
                $this->string($row->actor_type, 'stock_movement.actor_type'),
                $row->admin_email === null ? null : $this->string($row->admin_email, 'admin_user.email'),
                $row->note === null ? null : $this->string($row->note, 'stock_movement.note'),
                $this->dateTime($row->created_at),
            );
        }

        return $result;
    }

    private function nonNegative(Quantity $quantity): Quantity
    {
        return $quantity->milliUnits > 0 ? $quantity : Quantity::fromInteger(0);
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

    private function string(mixed $value, string $field): string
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

    private function dateTime(mixed $value): DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value)->setTimezone(new DateTimeZone('UTC'));
        }

        if (is_string($value)) {
            return new DateTimeImmutable($value, new DateTimeZone('UTC'));
        }

        throw new UnexpectedValueException('Neplatné datum skladového pohybu.');
    }
}
