--TEST--
VariantPrice keeps the variant amount in Money and rejects invalid values
--FILE--
<?php

use App\Modules\Pricing\Api\Dto\VariantPrice;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\Money;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$currency = new Currency('CZK', 2);
$price = new VariantPrice(15, 7, new Money(12345, $currency), true);

Assert::same(15, $price->productVariantId);
Assert::same(7, $price->salesMarketId);
Assert::same(12345, $price->amount->minorAmount);
Assert::same($currency, $price->amount->currency);
Assert::true($price->taxIncluded);

$netPrice = new VariantPrice(15, 7, new Money(999, $currency), false);
Assert::false($netPrice->taxIncluded);

Assert::exception(
    static fn () => new VariantPrice(0, 7, new Money(100, $currency), true),
    InvalidArgumentException::class,
);
Assert::exception(
    static fn () => new VariantPrice(15, 7, new Money(-1, $currency), true),
    InvalidArgumentException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
