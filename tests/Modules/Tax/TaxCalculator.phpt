--TEST--
TaxCalculator calculates exact VAT from net and gross without rounding
--FILE--
<?php

use App\\Modules\\Tax\\Api\\Dto\\TaxRate;
use App\\Modules\\Tax\\Infrastructure\\Calculation\\TaxCalculatorService;
use App\\Shared\\Domain\\Money\\Currency;
use App\\Shared\\Domain\\Money\\Money;
use App\\Shared\\Domain\\Percentage\\Percentage;
use Tester\\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$currency = new Currency('CZK', 2);
$rate = new TaxRate(
    1,
    1,
    'CZ',
    Percentage::fromBasisPoints(2100),
    new DateTimeImmutable('2024-01-01'),
    null,
);
$calculator = new TaxCalculatorService();

$fromNet = $calculator->calculateFromNet(new Money(10_000, $currency), $rate);
Assert::same(10_000, $fromNet->net->numerator);
Assert::same(1, $fromNet->net->denominator);
Assert::same(21, $fromNet->tax->numerator);
Assert::same(10, $fromNet->tax->denominator);
Assert::same(121, $fromNet->gross->numerator);
Assert::same(10, $fromNet->gross->denominator);

$fromGross = $calculator->calculateFromGross(new Money(12_100, $currency), $rate);
Assert::same(10_000, $fromGross->net->numerator);
Assert::same(1, $fromGross->net->denominator);
Assert::same(2_100, $fromGross->tax->numerator);
Assert::same(1, $fromGross->tax->denominator);
Assert::same(12_100, $fromGross->gross->numerator);
Assert::same(1, $fromGross->gross->denominator);

$zeroRate = new TaxRate(
    2,
    2,
    'CZ',
    Percentage::fromBasisPoints(0),
    new DateTimeImmutable('2024-01-01'),
    null,
);
$zero = $calculator->calculateFromGross(new Money(1_234, $currency), $zeroRate);
Assert::same(1_234, $zero->net->numerator);
Assert::same(1_234, $zero->gross->numerator);
Assert::same(0, $zero->tax->numerator);

$negative = $calculator->calculateFromNet(new Money(-10_000, $currency), $rate);
Assert::same(-21, $negative->tax->numerator);
Assert::same(10, $negative->tax->denominator);

echo "OK\\n";
?>
--EXPECT--
OK
