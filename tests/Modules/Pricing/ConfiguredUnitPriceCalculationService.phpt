--TEST--
ConfiguredUnitPriceCalculationService sums base price and selected option deltas exactly
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\CustomerOptionPriceReader;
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
    public function __construct(private ?VariantPrice $price) {}

    public function findPrice(int $productVariantId, MarketContext $marketContext): ?VariantPrice
    {
        return $this->price;
    }
};
$optionReader = new class($options) implements CustomerOptionPriceReader {
    /** @param array<int, CustomerOptionPrice> $prices */
    public function __construct(private array $prices) {}

    public function findPrice(int $productOptionValueId, MarketContext $marketContext): ?CustomerOptionPrice
    {
        return $this->prices[$productOptionValueId] ?? null;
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

Assert::same(null, $calculator->calculate(12, [999], $context), 'Missing option price must not be treated as zero.');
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

    public function findPrice(int $productOptionValueId, MarketContext $marketContext): ?CustomerOptionPrice
    {
        return $this->prices[$productOptionValueId] ?? null;
    }
};
$negativeCalculator = new ConfiguredUnitPriceCalculationService($variantReader, $discountReader);
Assert::exception(
    static fn () => $negativeCalculator->calculate(12, [21], $context),
    UnexpectedValueException::class,
);

$missingBaseReader = new class implements VariantPriceReader {
    public function findPrice(int $productVariantId, MarketContext $marketContext): ?VariantPrice
    {
        return null;
    }
};
$missingBaseCalculator = new ConfiguredUnitPriceCalculationService($missingBaseReader, $optionReader);
Assert::same(null, $missingBaseCalculator->calculate(12, [], $context));

echo "OK\n";
?>
--EXPECT--
OK
