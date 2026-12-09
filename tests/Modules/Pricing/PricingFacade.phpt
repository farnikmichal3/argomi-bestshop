--TEST--
PricingFacade delegates variant and customer option price lookups to public reader contracts
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\ConfiguredUnitPriceCalculator;
use App\Modules\Pricing\Api\CustomerOptionPriceReader;
use App\Modules\Pricing\Api\Dto\CustomerOptionPrice;
use App\Modules\Pricing\Api\Dto\VariantPrice;
use App\Modules\Pricing\Api\Dto\ReferencePriceResult;
use App\Modules\Pricing\Api\ReferencePriceCalculator;
use App\Modules\Pricing\Api\ReferencePriceStatus;
use App\Modules\Pricing\Api\PriceSubjectType;
use App\Modules\Pricing\Api\PriceUnavailableException;
use App\Modules\Pricing\Api\PricingFacade;
use App\Modules\Pricing\Api\VariantPriceReader;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\Money;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$currency = new Currency('CZK', 2);
$marketContext = new MarketContext(7, 'CZ', 'CZ', 'cs', $currency);
$expectedVariant = new VariantPrice(15, 7, new Money(12345, $currency), true);
$expectedOption = new CustomerOptionPrice(27, 7, new Money(-250, $currency), false);

$variantReader = new class($expectedVariant) implements VariantPriceReader {
    public function __construct(private VariantPrice $expected) {}

    public function findPrice(int $productVariantId, MarketContext $marketContext): VariantPrice
    {
        Assert::same(15, $productVariantId);
        Assert::same('CZ', $marketContext->marketCode);
        Assert::same('CZK', $marketContext->currency->code);

        return $this->expected;
    }
};

$optionReader = new class($expectedOption) implements CustomerOptionPriceReader {
    public function __construct(private CustomerOptionPrice $expected) {}

    public function findPrice(int $productOptionValueId, MarketContext $marketContext): CustomerOptionPrice
    {
        Assert::same(27, $productOptionValueId);
        Assert::same('CZ', $marketContext->marketCode);
        Assert::same('CZK', $marketContext->currency->code);

        return $this->expected;
    }
};

$calculator = new class implements ConfiguredUnitPriceCalculator {
    public function calculate(int $productVariantId, array $productOptionValueIds, MarketContext $marketContext): \App\Modules\Pricing\Api\Dto\ConfiguredUnitPrice
    {
        Assert::same(15, $productVariantId);
        Assert::same([27], $productOptionValueIds);

        throw new PriceUnavailableException(PriceSubjectType::CUSTOMER_OPTION_VALUE, 27, $marketContext);
    }
};

$periodStart = new DateTimeImmutable('2026-11-01T00:00:00+00:00');
$periodEnd = new DateTimeImmutable('2026-12-01T00:00:00+00:00');
$referenceResult = new ReferencePriceResult(
    ReferencePriceStatus::ManualReview,
    null,
    15,
    [27],
    7,
    $currency,
    $periodStart,
    $periodEnd,
    'HISTORICAL_AVAILABILITY_UNKNOWN',
);
$referenceCalculator = new class($referenceResult) implements ReferencePriceCalculator {
    public function __construct(private ReferencePriceResult $result) {}

    public function calculate(
        int $productVariantId,
        array $selectedOptionValueIds,
        MarketContext $marketContext,
        DateTimeImmutable $periodStart,
        DateTimeImmutable $periodEnd,
    ): ReferencePriceResult {
        Assert::same(15, $productVariantId);
        Assert::same([27], $selectedOptionValueIds);
        Assert::same(7, $marketContext->marketId);
        Assert::same('2026-11-01', $periodStart->format('Y-m-d'));
        Assert::same('2026-12-01', $periodEnd->format('Y-m-d'));
        return $this->result;
    }
};

$facade = new PricingFacade($variantReader, $optionReader, $calculator, $referenceCalculator);

Assert::true((new ReflectionClass(PricingFacade::class))->isFinal());
Assert::true((new ReflectionClass(PricingFacade::class))->isReadOnly());
Assert::same($expectedVariant, $facade->findVariantPrice(15, $marketContext));
Assert::same($expectedOption, $facade->findCustomerOptionPrice(27, $marketContext));
Assert::same($referenceResult, $facade->calculateLowestReferencePrice(15, [27], $marketContext, $periodStart, $periodEnd));

$missingVariantReader = new class implements VariantPriceReader {
    public function findPrice(int $productVariantId, MarketContext $marketContext): VariantPrice
    {
        throw new PriceUnavailableException(PriceSubjectType::VARIANT, $productVariantId, $marketContext);
    }
};
$missingOptionReader = new class implements CustomerOptionPriceReader {
    public function findPrice(int $productOptionValueId, MarketContext $marketContext): CustomerOptionPrice
    {
        throw new PriceUnavailableException(PriceSubjectType::CUSTOMER_OPTION_VALUE, $productOptionValueId, $marketContext);
    }
};
$missingPriceFacade = new PricingFacade($missingVariantReader, $missingOptionReader, $calculator, $referenceCalculator);
/** @var PriceUnavailableException $missingVariantException */
$missingVariantException = Assert::exception(
    static fn () => $missingPriceFacade->findVariantPrice(15, $marketContext),
    PriceUnavailableException::class,
);
Assert::same(PriceSubjectType::VARIANT, $missingVariantException->subjectType);
Assert::same(15, $missingVariantException->subjectId);
Assert::same($marketContext, $missingVariantException->marketContext);

/** @var PriceUnavailableException $missingOptionException */
$missingOptionException = Assert::exception(
    static fn () => $missingPriceFacade->findCustomerOptionPrice(27, $marketContext),
    PriceUnavailableException::class,
);
Assert::same(PriceSubjectType::CUSTOMER_OPTION_VALUE, $missingOptionException->subjectType);
Assert::same(27, $missingOptionException->subjectId);
Assert::same($marketContext, $missingOptionException->marketContext);
Assert::exception(
    static fn () => $facade->calculateConfiguredUnitPrice(15, [27], $marketContext),
    PriceUnavailableException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
