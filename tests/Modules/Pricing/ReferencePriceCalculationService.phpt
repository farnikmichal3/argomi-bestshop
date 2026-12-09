--TEST--
ReferencePriceCalculationService reconstructs lowest gross configured price only during proven availability
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\Dto\PriceHistoryPoint;
use App\Modules\Pricing\Api\Dto\VariantOfferAvailabilityEvent;
use App\Modules\Pricing\Api\PriceHistoryReader;
use App\Modules\Pricing\Api\PriceSubjectType;
use App\Modules\Pricing\Api\ReferencePriceStatus;
use App\Modules\Pricing\Api\ReferencePricePolicyReader;
use App\Modules\Pricing\Api\ReferencePriceChannel;
use App\Modules\Pricing\Api\VariantOfferAvailabilityReader;
use App\Modules\Pricing\Application\ReferencePriceCalculationService;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\Money;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$currency = new Currency('CZK', 2);
$context = new MarketContext(4, 'CZ', 'CZ', 'cs', $currency);
$start = new DateTimeImmutable('2026-11-01T00:00:00+00:00');
$end = new DateTimeImmutable('2026-12-01T00:00:00+00:00');

$history = [
    'VARIANT:12' => [
        new PriceHistoryPoint(101, PriceSubjectType::VARIANT, 12, new Money(10000, $currency), true, new DateTimeImmutable('2026-10-01T00:00:00+00:00')),
        new PriceHistoryPoint(102, PriceSubjectType::VARIANT, 12, new Money(9000, $currency), true, new DateTimeImmutable('2026-11-10T00:00:00+00:00')),
        new PriceHistoryPoint(103, PriceSubjectType::VARIANT, 12, new Money(11000, $currency), true, new DateTimeImmutable('2026-11-25T00:00:00+00:00')),
    ],
    'CUSTOMER_OPTION_VALUE:21' => [
        new PriceHistoryPoint(102, PriceSubjectType::CUSTOMER_OPTION_VALUE, 21, new Money(2000, $currency), true, new DateTimeImmutable('2026-10-01T00:00:00+00:00')),
        new PriceHistoryPoint(202, PriceSubjectType::CUSTOMER_OPTION_VALUE, 21, new Money(1000, $currency), true, new DateTimeImmutable('2026-11-15T00:00:00+00:00')),
    ],
];
$priceReader = new class($history) implements PriceHistoryReader {
    /** @param array<string, list<PriceHistoryPoint>> $history */
    public function __construct(private array $history) {}

    public function findHistory(
        PriceSubjectType $subjectType,
        int $subjectId,
        MarketContext $marketContext,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): array {
        return $this->history[$subjectType->value . ':' . $subjectId] ?? [];
    }
};
$availability = [
    new VariantOfferAvailabilityEvent(201, 12, true, new DateTimeImmutable('2026-10-01T00:00:00+00:00'), 'baseline'),
    new VariantOfferAvailabilityEvent(202, 12, false, new DateTimeImmutable('2026-11-20T00:00:00+00:00'), 'product_deactivated'),
    new VariantOfferAvailabilityEvent(203, 12, true, new DateTimeImmutable('2026-11-25T00:00:00+00:00'), 'product_activated'),
];
$availabilityReader = new class($availability) implements VariantOfferAvailabilityReader {
    /** @param list<VariantOfferAvailabilityEvent> $events */
    public function __construct(private array $events) {}

    public function findHistoryForPeriod(
        int $productVariantId,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): array {
        return $this->events;
    }
};

$verifiedPolicy = new class implements ReferencePricePolicyReader {
    public function isLegalReferenceUnitVerified(
        int $productVariantId,
        array $selectedOptionValueIds,
        MarketContext $marketContext,
        ReferencePriceChannel $channel,
    ): bool {
        return true;
    }
};
$service = new ReferencePriceCalculationService($priceReader, $availabilityReader, $verifiedPolicy);
$result = $service->calculate(12, [21], $context, $start, $end);
Assert::same(ReferencePriceStatus::Automatic, $result->status);
Assert::notNull($result->amount);
Assert::same(10000, $result->amount->minorAmount);
Assert::same('CZK', $result->amount->currency->code);
Assert::same(null, $result->reasonCode);
Assert::same(4, $result->salesMarketId);
Assert::same('CZK', $result->currency->code);
Assert::same(ReferencePriceChannel::Storefront, $result->channel);
Assert::same('fixed-option-deltas-v1', $result->pricingModelVersion);
Assert::count(5, $result->priceEvidence);
Assert::count(3, $result->availabilityEvidence);

// Změna účinná přesně v periodEnd už do předchozího období nepatří.
$boundaryHistory = $history;
$boundaryHistory['VARIANT:12'][] = new PriceHistoryPoint(
    104,
    PriceSubjectType::VARIANT,
    12,
    new Money(5000, $currency),
    true,
    $end,
);
$boundaryPriceReader = new class($boundaryHistory) implements PriceHistoryReader {
    public function __construct(private array $history) {}

    public function findHistory(
        PriceSubjectType $subjectType,
        int $subjectId,
        MarketContext $marketContext,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): array {
        return $this->history[$subjectType->value . ':' . $subjectId] ?? [];
    }
};
$boundaryResult = (new ReferencePriceCalculationService($boundaryPriceReader, $availabilityReader, $verifiedPolicy))
    ->calculate(12, [21], $context, $start, $end);
Assert::same(ReferencePriceStatus::Automatic, $boundaryResult->status);
Assert::notNull($boundaryResult->amount);
Assert::same(10000, $boundaryResult->amount->minorAmount);


// Bez explicitně ověřené právní jednotky výrobku se výsledek nesmí uvolnit automaticky.
$unverifiedPolicy = new class implements ReferencePricePolicyReader {
    public function isLegalReferenceUnitVerified(
        int $productVariantId,
        array $selectedOptionValueIds,
        MarketContext $marketContext,
        ReferencePriceChannel $channel,
    ): bool {
        return false;
    }
};
$unverifiedResult = (new ReferencePriceCalculationService($priceReader, $availabilityReader, $unverifiedPolicy))
    ->calculate(12, [21], $context, $start, $end);
Assert::same(ReferencePriceStatus::ManualReview, $unverifiedResult->status);
Assert::same('LEGAL_REFERENCE_UNIT_UNVERIFIED', $unverifiedResult->reasonCode);
Assert::count(5, $unverifiedResult->priceEvidence);

// The last price effective before the window must participate even when it is below every change inside it.
$startPriceReader = new class($currency) implements PriceHistoryReader {
    public function __construct(private Currency $currency) {}

    public function findHistory(
        PriceSubjectType $subjectType,
        int $subjectId,
        MarketContext $marketContext,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): array {
        return [
            new PriceHistoryPoint(301, PriceSubjectType::VARIANT, 12, new Money(10000, $this->currency), true, new DateTimeImmutable('2026-10-01T00:00:00+00:00')),
            new PriceHistoryPoint(302, PriceSubjectType::VARIANT, 12, new Money(12000, $this->currency), true, new DateTimeImmutable('2026-11-10T00:00:00+00:00')),
        ];
    }
};
$alwaysAvailable = new class implements VariantOfferAvailabilityReader {
    public function findHistoryForPeriod(
        int $productVariantId,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): array {
        return [new VariantOfferAvailabilityEvent(
            303,
            12,
            true,
            new DateTimeImmutable('2026-10-01T00:00:00+00:00'),
            'baseline',
        )];
    }
};
$startPriceResult = (new ReferencePriceCalculationService($startPriceReader, $alwaysAvailable, $verifiedPolicy))
    ->calculate(12, [], $context, $start, $end);
Assert::same(ReferencePriceStatus::Automatic, $startPriceResult->status);
Assert::notNull($startPriceResult->amount);
Assert::same(10000, $startPriceResult->amount->minorAmount);

// A netto component cannot be reconstructed without a complete historical Tax decision.
$netHistory = $history;
$netHistory['CUSTOMER_OPTION_VALUE:21'] = [
    new PriceHistoryPoint(102, PriceSubjectType::CUSTOMER_OPTION_VALUE, 21, new Money(2000, $currency), false, new DateTimeImmutable('2026-10-01T00:00:00+00:00')),
];
$netReader = new class($netHistory) implements PriceHistoryReader {
    public function __construct(private array $history) {}

    public function findHistory(
        PriceSubjectType $subjectType,
        int $subjectId,
        MarketContext $marketContext,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): array {
        return $this->history[$subjectType->value . ':' . $subjectId] ?? [];
    }
};
$netResult = (new ReferencePriceCalculationService($netReader, $availabilityReader, $verifiedPolicy))
    ->calculate(12, [21], $context, $start, $end);
Assert::same(ReferencePriceStatus::ManualReview, $netResult->status);
Assert::same('HISTORICAL_TAX_CONTEXT_REQUIRED', $netResult->reasonCode);

// Legacy baseline created after the requested window cannot prove earlier availability.
$lateBaseline = new class implements VariantOfferAvailabilityReader {
    public function findHistoryForPeriod(
        int $productVariantId,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): array {
        return [new VariantOfferAvailabilityEvent(
            202,
            12,
            true,
            new DateTimeImmutable('2026-11-15T00:00:00+00:00'),
            'baseline',
        )];
    }
};
$lateResult = (new ReferencePriceCalculationService($priceReader, $lateBaseline, $verifiedPolicy))
    ->calculate(12, [21], $context, $start, $end);
Assert::same(ReferencePriceStatus::ManualReview, $lateResult->status);
Assert::same('HISTORICAL_AVAILABILITY_UNKNOWN', $lateResult->reasonCode);

// A newly created variant did not exist before its creation and is safely unavailable.
$newVariantAvailability = new class implements VariantOfferAvailabilityReader {
    public function findHistoryForPeriod(
        int $productVariantId,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): array {
        return [new VariantOfferAvailabilityEvent(
            203,
            12,
            false,
            new DateTimeImmutable('2026-11-15T00:00:00+00:00'),
            'variant_created',
        )];
    }
};
$newVariantResult = (new ReferencePriceCalculationService($priceReader, $newVariantAvailability, $verifiedPolicy))
    ->calculate(12, [21], $context, $start, $end);
Assert::same(ReferencePriceStatus::Rejected, $newVariantResult->status);
Assert::same('NO_PUBLIC_AVAILABILITY', $newVariantResult->reasonCode);

Assert::exception(
    static fn () => $service->calculate(12, [21, 21], $context, $start, $end),
    InvalidArgumentException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
