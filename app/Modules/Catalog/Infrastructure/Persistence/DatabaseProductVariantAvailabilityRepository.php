<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Persistence;

use App\Modules\Catalog\Api\Dto\ProductVariantAvailabilityEvent;
use App\Modules\Catalog\Api\ProductVariantAvailabilityChangeReason;
use App\Modules\Catalog\Api\ProductVariantAvailabilityReader;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;
use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use UnexpectedValueException;

/**
 * Zapisuje změny veřejné dostupnosti varianty a čte její append-only historii.
 *
 * Baseline migrace je pouze důkazem stavu od okamžiku migrace, nikoliv zpětně.
 */
final readonly class DatabaseProductVariantAvailabilityRepository implements ProductVariantAvailabilityReader
{
    public function __construct(private Explorer $database) {}

    public function record(
        int $productVariantId,
        bool $isAvailable,
        ProductVariantAvailabilityChangeReason $reason,
    ): void {
        if ($productVariantId < 1) {
            throw new InvalidArgumentException('ID varianty musí být kladné.');
        }

        $latest = $this->database->table('product_variant_availability_history')
            ->where('product_variant_id', $productVariantId)
            ->order('effective_at DESC, id DESC')
            ->limit(1)
            ->fetch();

        if ($latest !== null && $this->readBoolean($latest->is_available) === $isAvailable) {
            return;
        }

        $effectiveAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        if ($latest !== null) {
            $latestAt = $this->readDateTime($latest->effective_at);
            if ($effectiveAt <= $latestAt) {
                $effectiveAt = $latestAt->modify('+1 microsecond');
            }
        }

        $this->database->table('product_variant_availability_history')->insert([
            'product_variant_id' => $productVariantId,
            'is_available' => $isAvailable ? 1 : 0,
            'effective_at' => $effectiveAt->format('Y-m-d H:i:s.u'),
            'change_reason' => $reason->value,
        ]);
    }

    public function recordForProduct(
        int $productId,
        bool $isAvailable,
        ProductVariantAvailabilityChangeReason $reason,
    ): void {
        if ($productId < 1) {
            throw new InvalidArgumentException('ID produktu musí být kladné.');
        }

        foreach ($this->database->table('product_variant')
            ->where('product_id', $productId)
            ->fetchAll() as $variant) {
            $variantId = $this->readPositiveInteger($variant->id);
            $variantIsActive = $this->readBoolean($variant->is_active);

            $this->record($variantId, $isAvailable && $variantIsActive, $reason);
        }
    }

    public function findHistoryForPeriod(
        int $productVariantId,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): array {
        if ($productVariantId < 1 || $periodEnd <= $periodStart) {
            throw new InvalidArgumentException('Identita varianty nebo referenční období není platné.');
        }

        $criteria = ['product_variant_id' => $productVariantId];
        $start = $periodStart->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
        $end = $periodEnd->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
        $events = [];

        $before = $this->database->table('product_variant_availability_history')
            ->where($criteria)
            ->where('effective_at <= ?', $start)
            ->order('effective_at DESC, id DESC')
            ->limit(1)
            ->fetch();
        if ($before !== null) {
            $events[] = $this->mapEvent($before);
        }

        foreach ($this->database->table('product_variant_availability_history')
            ->where($criteria)
            ->where('effective_at > ?', $start)
            ->where('effective_at <= ?', $end)
            ->order('effective_at ASC, id ASC')
            ->fetchAll() as $row) {
            $events[] = $this->mapEvent($row);
        }

        return $events;
    }

    private function mapEvent(ActiveRow $row): ProductVariantAvailabilityEvent
    {
        $id = $this->readPositiveInteger($row->product_variant_id);
        $available = $this->readBoolean($row->is_available);

        if (!is_string($row->change_reason)) {
            throw new UnexpectedValueException('Historie dostupnosti obsahuje neplatný důvod změny.');
        }
        $reason = ProductVariantAvailabilityChangeReason::tryFrom($row->change_reason);
        if ($reason === null) {
            throw new UnexpectedValueException('Historie dostupnosti obsahuje neznámý důvod změny.');
        }

        return new ProductVariantAvailabilityEvent(
            $id,
            $available,
            $this->readDateTime($row->effective_at),
            $reason,
        );
    }

    private function readBoolean(mixed $value): bool
    {
        if ($value === true || $value === 1 || $value === '1') {
            return true;
        }
        if ($value === false || $value === 0 || $value === '0') {
            return false;
        }
        throw new UnexpectedValueException('Historie dostupnosti obsahuje neplatný příznak.');
    }

    private function readDateTime(mixed $value): DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value)->setTimezone(new DateTimeZone('UTC'));
        }
        if (is_string($value)) {
            return new DateTimeImmutable($value, new DateTimeZone('UTC'));
        }
        throw new UnexpectedValueException('Historie dostupnosti obsahuje neplatný čas.');
    }

    private function readPositiveInteger(mixed $value): int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value)) {
            $integer = filter_var($value, FILTER_VALIDATE_INT);
            if (is_int($integer) && $integer > 0) {
                return $integer;
            }
        }
        throw new UnexpectedValueException('Historie dostupnosti obsahuje neplatné ID varianty.');
    }
}
