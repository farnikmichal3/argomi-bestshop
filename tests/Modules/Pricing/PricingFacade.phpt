--TEST--
PricingFacade delegates variant price lookups to its public reader contract
--FILE--
<?php

use App\Modules\Pricing\Api\Dto\VariantPrice;
use App\Modules\Pricing\Api\PricingFacade;
use App\Modules\Pricing\Api\VariantPriceReader;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\Money;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$currency = new Currency('CZK', 2);
$expected = new VariantPrice(15, new Money(12345, $currency), true);
$reader = new class($expected) implements VariantPriceReader {
    public function __construct(private VariantPrice $expected) {}

    public function findPrice(int $productVariantId, Currency $currency): ?VariantPrice
    {
        Assert::same(15, $productVariantId);
        Assert::same('CZK', $currency->code);

        return $this->expected;
    }
};

$facade = new PricingFacade($reader);

Assert::true((new ReflectionClass(PricingFacade::class))->isFinal());
Assert::true((new ReflectionClass(PricingFacade::class))->isReadOnly());
Assert::same($expected, $facade->findVariantPrice(15, $currency));

echo "OK\n";
?>
--EXPECT--
OK
