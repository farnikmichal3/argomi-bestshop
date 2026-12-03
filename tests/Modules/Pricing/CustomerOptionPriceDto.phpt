--TEST--
CustomerOptionPrice preserves signed money, tax class and tax inclusion
--FILE--
<?php

use App\Modules\Pricing\Api\Dto\CustomerOptionPrice;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\Money;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$currency = new Currency('CZK', 2);
$price = new CustomerOptionPrice(12, 7, new Money(-1250, $currency), 2, false);

Assert::same(12, $price->productOptionValueId);
Assert::same(7, $price->salesMarketId);
Assert::same(-1250, $price->delta->minorAmount);
Assert::same($currency, $price->delta->currency);
Assert::same(2, $price->taxClassId);
Assert::false($price->taxIncluded);

Assert::exception(
    static fn () => new CustomerOptionPrice(0, 7, new Money(0, $currency), 1, true),
    InvalidArgumentException::class,
);
Assert::exception(
    static fn () => new CustomerOptionPrice(1, 7, new Money(0, $currency), 0, true),
    InvalidArgumentException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
