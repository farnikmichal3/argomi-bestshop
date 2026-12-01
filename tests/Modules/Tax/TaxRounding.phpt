--TEST--
Tax rounding uses half away from zero and preserves the supplied net or gross amount
--FILE--
<?php

use App\Modules\Tax\Api\Dto\TaxAmount;
use App\Modules\Tax\Api\Dto\TaxRate;
use App\Modules\Tax\Infrastructure\Calculation\TaxCalculatorService;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\Money;
use App\Shared\Domain\Percentage\Percentage;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$czk = new Currency('CZK', 2);
$calculator = new TaxCalculatorService();

// Přesná polovina se zaokrouhluje od nuly, a to symetricky pro obě znaménka.
Assert::same(1, (new TaxAmount(1, 2, $czk))->toMoneyRounded()->minorAmount);
Assert::same(-1, (new TaxAmount(-1, 2, $czk))->toMoneyRounded()->minorAmount);
Assert::same(2, (new TaxAmount(3, 2, $czk))->toMoneyRounded()->minorAmount);
Assert::same(-2, (new TaxAmount(-3, 2, $czk))->toMoneyRounded()->minorAmount);
Assert::same(0, (new TaxAmount(1, 3, $czk))->toMoneyRounded()->minorAmount);
Assert::same(1, (new TaxAmount(2, 3, $czk))->toMoneyRounded()->minorAmount);
Assert::same(-1, (new TaxAmount(-2, 3, $czk))->toMoneyRounded()->minorAmount);

// Přesnost měny určuje minor units; převod nemění identitu měny.
foreach ([0, 2, 3, 4] as $minorUnits) {
    $currency = new Currency('XYZ', $minorUnits);
    $rounded = (new TaxAmount(5, 2, $currency))->toMoneyRounded();
    Assert::same(3, $rounded->minorAmount);
    Assert::same($currency, $rounded->currency);
}

$halfRate = new TaxRate(
    1,
    1,
    'CZ',
    Percentage::fromBasisPoints(5000),
    new DateTimeImmutable('2024-01-01'),
    null,
);

// Výpočet z netto zachová netto a dopočítá brutto z již zaokrouhlené daně.
$fromNet = $calculator->calculateRoundedFromNet(new Money(1, $czk), $halfRate);
Assert::same(1, $fromNet->net->minorAmount);
Assert::same(1, $fromNet->tax->minorAmount);
Assert::same(2, $fromNet->gross->minorAmount);
Assert::same(2, $fromNet->net->add($fromNet->tax)->minorAmount);

// Výpočet z brutto zachová brutto a netto dopočítá rozdílem.
$fromGross = $calculator->calculateRoundedFromGross(new Money(2, $czk), $halfRate);
Assert::same(1, $fromGross->net->minorAmount);
Assert::same(1, $fromGross->tax->minorAmount);
Assert::same(2, $fromGross->gross->minorAmount);

// Záporné částky (např. vratky) dodržují stejné pravidlo.
$negativeNet = $calculator->calculateRoundedFromNet(new Money(-1, $czk), $halfRate);
Assert::same(-1, $negativeNet->net->minorAmount);
Assert::same(-1, $negativeNet->tax->minorAmount);
Assert::same(-2, $negativeNet->gross->minorAmount);

$negativeGross = $calculator->calculateRoundedFromGross(new Money(-2, $czk), $halfRate);
Assert::same(-1, $negativeGross->net->minorAmount);
Assert::same(-1, $negativeGross->tax->minorAmount);
Assert::same(-2, $negativeGross->gross->minorAmount);

echo "OK\n";
?>
--EXPECT--
OK
