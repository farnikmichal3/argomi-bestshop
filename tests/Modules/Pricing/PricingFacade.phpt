--TEST--
PricingFacade delegates variant and customer option price lookups to public reader contracts
--FILE--
<?php

use App\Modules\Pricing\Api\CustomerOptionPriceReader;
use App\Modules\Pricing\Api\Dto\CustomerOptionPrice;
use App\Modules\Pricing\Api\Dto\VariantPrice;
use App\Modules\Pricing\Api\PricingFacade;
use App\Modules\Pricing\Api\VariantPriceReader;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\Money;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$currency = new Currency('CZK', 2);
$expectedVariant = new VariantPrice(15, new Money(12345, $currency), true);
$expectedOption = new CustomerOptionPrice(27, new Money(-250, $currency), 2, false);

$variantReader = new class($expectedVariant) implements VariantPriceReader {
    public function __construct(private VariantPrice $expected) {}

    public function findPrice(int $productVariantId, Currency $currency): ?VariantPrice
    {
        Assert::same(15, $productVariantId);
        Assert::same('CZK', $currency->code);

        return $this->expected;
    }
};

$optionReader = new class($expectedOption) implements CustomerOptionPriceReader {
    public function __construct(private CustomerOptionPrice $expected) {}

    public function findPrice(int $productOptionValueId, Currency $currency): ?CustomerOptionPrice
    {
        Assert::same(27, $productOptionValueId);
        Assert::same('CZK', $currency->code);

        return $this->expected;
    }
};

$facade = new PricingFacade($variantReader, $optionReader);

Assert::true((new ReflectionClass(PricingFacade::class))->isFinal());
Assert::true((new ReflectionClass(PricingFacade::class))->isReadOnly());
Assert::same($expectedVariant, $facade->findVariantPrice(15, $currency));
Assert::same($expectedOption, $facade->findCustomerOptionPrice(27, $currency));

echo "OK\\n";
?>
--EXPECT--
OK
