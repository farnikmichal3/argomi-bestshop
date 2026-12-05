--TEST--
ConfiguredUnitPriceCalculationService sums base price and selected option deltas exactly
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\CustomerOptionPriceReader;
use App\Modules\Pricing\Api\PriceSubjectType;
use App\Modules\Pricing\Api\PriceUnavailableException;
use App\Modules\Pricing\Api\PriceSubjectType;
use App\Modules\Pricing\Api\PriceUnavailableException;
use App\Modules\Pricing\Api\Dto\CustomerOptionPrice;
use App\Modules\Pricing\Api\Dto\VariantPrice;
use App\Modules\Pricing\Application\ConfiguredUnitPriceCalculationService;
use App\Modules\Pricing\Api\VariantPriceReader;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\Money;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$currency = new Currency('EUR', 2);
$context = new MarketContext(4, 'CZ', 'CZ', 'cs', $currency);
$base = new VariantPrice(12, 4, new Money(10000, $currency), true);
$options = [
    21 => new CustomerOptionPrice(21, 4, new Money(2500, $currency), false),
    22 => new CustomerOptionPrice(22, 4, new Money(-500, $currency), true),
];
$variantReader = new class($base) implements VariantPriceReader {
    public function __construct(private VariantPrice $price) {}

    public function findPrice(int $productVariantId, MarketContext $marketContext): VariantPrice
    {
        return $this->price;
    }
};
$optionReader = new class($options) implements CustomerOptionPriceReader {
    /** @param array<int, CustomerOptionPrice> $prices */
    public function __construct(private array $prices) {}

    public function findPrice(int $productOptionValueId, MarketContext $marketContext): CustomerOptionPrice
    {
        return $this->prices[$productOptionValueId] ?? throw new PriceUnavailableException(
            PriceSubjectType::CUSTOMER_OPTION_VALUE,
            $productOptionValueId,
            $marketContext,
        );
    }
};
$calculator = new ConfiguredUnitPriceCalculationService($variantReader, $optionReader);

$result = $calculator->calculate(12, [21, 22], $context);
Assert::notNull($result);
Assert::same(12000, $result->nominalTotal->minorAmount);
Assert::same('EUR', $result->nominalTotal->currency->code);
Assert::same(10000, $result->basePrice->amount->minorAmount);
Assert::same([21, 22], array_map(static fn(CustomerOptionPrice $price): int => $price->productOptionValueId, $result->optionPrices));
Assert::true($result->basePrice->taxIncluded);
Assert::false($result->optionPrices[0]->taxIncluded);
Assert::true($result->optionPrices[1]->taxIncluded);

$withoutOptions = $calculator->calculate(12, [], $context);
Assert::notNull($withoutOptions);
Assert::same(10000, $withoutOptions->nominalTotal->minorAmount);
Assert::same([], $withoutOptions->optionPrices);

/** @var PriceUnavailableException $missingOptionException */
$missingOptionException = Assert::exception(
    static fn () => $calculator->calculate(12, [999], $context),
    PriceUnavailableException::class,
);
Assert::same(PriceSubjectType::CUSTOMER_OPTION_VALUE, $missingOptionException->subjectType);
Assert::same(999, $missingOptionException->subjectId);
Assert::same($context, $missingOptionException->marketContext);
Assert::same('pricing.price_unavailable', PriceUnavailableException::TRANSLATION_KEY);
Assert::exception(
    static fn () => $calculator->calculate(12, [21, 21], $context),
    InvalidArgumentException::class,
);
Assert::exception(
    static fn () => $calculator->calculate(12, [0], $context),
    InvalidArgumentException::class,
);

$discounts = [
    21 => new CustomerOptionPrice(21, 4, new Money(-10001, $currency), false),
];
$discountReader = new class($discounts) implements CustomerOptionPriceReader {
    /** @param array<int, CustomerOptionPrice> $prices */
    public function __construct(private array $prices) {}

    public function findPrice(int $productOptionValueId, MarketContext $marketContext): CustomerOptionPrice
    {
        return $this->prices[$productOptionValueId] ?? throw new PriceUnavailableException(
            PriceSubjectType::CUSTOMER_OPTION_VALUE,
            $productOptionValueId,
            $marketContext,
        );
    }
};
$negativeCalculator = new ConfiguredUnitPriceCalculationService($variantReader, $discountReader);
Assert::exception(
    static fn () => $negativeCalculator->calculate(12, [21], $context),
    UnexpectedValueException::class,
);

$missingBaseReader = new class implements VariantPriceReader {
    public function findPrice(int $productVariantId, MarketContext $marketContext): VariantPrice
    {
        throw new PriceUnavailableException(PriceSubjectType::VARIANT, $productVariantId, $marketContext);
    }
};
$missingBaseCalculator = new ConfiguredUnitPriceCalculationService($missingBaseReader, $optionReader);
/** @var PriceUnavailableException $missingBaseException */
$missingBaseException = Assert::exception(
    static fn () => $missingBaseCalculator->calculate(12, [], $context),
    PriceUnavailableException::class,
);
Assert::same(PriceSubjectType::VARIANT, $missingBaseException->subjectType);
Assert::same(12, $missingBaseException->subjectId);
Assert::same($context, $missingBaseException->marketContext);

echo "OK\n";
?>
--EXPECT--
OK
