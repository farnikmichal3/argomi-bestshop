<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\PriceHistoryReader;
use App\Modules\Pricing\Api\PriceSubjectType;
use App\Modules\Pricing\Api\Dto\PriceHistoryPoint;
use App\Shared\Domain\Money\Money;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;
use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use UnexpectedValueException;

/** Čte neměnné cenové body variant a zákaznických voleb přes Nette Explorer. */
final readonly class PriceHistoryQueryService implements PriceHistoryReader
{
    public function __construct(private Explorer $database) {}

    public function findHistory(
        PriceSubjectType $subjectType,
        int $subjectId,
        MarketContext $marketContext,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): array {
        if ($subjectId < 1 || $periodEnd <= $periodStart) {
            throw new InvalidArgumentException('Cenová položka nebo historické období není platné.');
        }

        [$table, $idColumn, $amountColumn] = match ($subjectType) {
            PriceSubjectType::VARIANT => ['variant_price_history', 'product_variant_id', 'amount_minor'],
            PriceSubjectType::CUSTOMER_OPTION_VALUE => ['option_value_price_history', 'product_option_value_id', 'delta_minor'],
        };

        $criteria = [
            $idColumn => $subjectId,
            'sales_market_id' => $marketContext->marketId,
            'currency' => $marketContext->currency->code,
        ];
        $start = $periodStart->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
        $end = $periodEnd->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.u');
        $points = [];

        $before = $this->database->table($table)
            ->where($criteria)
            ->where('effective_at <= ?', $start)
            ->order('effective_at DESC, id DESC')
            ->limit(1)
            ->fetch();
        if ($before !== null) {
            $points[] = $this->map($before, $subjectType, $subjectId, $amountColumn, $marketContext);
        }

        foreach ($this->database->table($table)
            ->where($criteria)
            ->where('effective_at > ?', $start)
            ->where('effective_at <= ?', $end)
            ->order('effective_at ASC, id ASC')
            ->fetchAll() as $row) {
            $points[] = $this->map($row, $subjectType, $subjectId, $amountColumn, $marketContext);
        }

        return $points;
    }

    private function map(
        ActiveRow $row,
        PriceSubjectType $subjectType,
        int $subjectId,
        string $amountColumn,
        MarketContext $marketContext,
    ): PriceHistoryPoint {
        $amount = $this->readInteger($row->{$amountColumn});
        $taxIncluded = $this->readBoolean($row->tax_included);
        $effectiveAt = $this->readDateTime($row->effective_at);

        return new PriceHistoryPoint(
            $this->readInteger($row->id),
            $subjectType,
            $subjectId,
            new Money($amount, $marketContext->currency),
            $taxIncluded,
            $effectiveAt,
        );
    }

    private function readInteger(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }
        if (!is_string($value) || preg_match('/\\A-?\\d+\\z/D', $value) !== 1) {
            throw new UnexpectedValueException('Historie ceny obsahuje neplatnou celočíselnou částku.');
        }
        $parsed = filter_var($value, FILTER_VALIDATE_INT);
        if (!is_int($parsed)) {
            throw new UnexpectedValueException('Historická cenová částka je mimo podporovaný rozsah.');
        }
        return $parsed;
    }

    private function readBoolean(mixed $value): bool
    {
        if ($value === true || $value === 1 || $value === '1') {
            return true;
        }
        if ($value === false || $value === 0 || $value === '0') {
            return false;
        }
        throw new UnexpectedValueException('Historie ceny obsahuje neplatný příznak tax_included.');
    }

    private function readDateTime(mixed $value): DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value)->setTimezone(new DateTimeZone('UTC'));
        }
        if (is_string($value)) {
            return new DateTimeImmutable($value, new DateTimeZone('UTC'));
        }
        throw new UnexpectedValueException('Historie ceny obsahuje neplatný čas účinnosti.');
    }
}
