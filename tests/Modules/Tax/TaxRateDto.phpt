--TEST--
TaxRate DTO enforces country, identifiers, non-negative rate and inclusive date range
--FILE--
<?php

use App\Modules\Tax\Api\Dto\TaxRate;
use App\Shared\Domain\Percentage\Percentage;
use DateTimeImmutable;
use InvalidArgumentException;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$from = new DateTimeImmutable('2026-01-01');
$to = new DateTimeImmutable('2026-12-31');
$rate = new TaxRate(10, 2, 'CZ', Percentage::fromBasisPoints(2100), $from, $to);

Assert::same(2100, $rate->rate->toBasisPoints());
Assert::true($rate->isEffectiveOn(new DateTimeImmutable('2026-01-01')));
Assert::true($rate->isEffectiveOn(new DateTimeImmutable('2026-12-31')));
Assert::false($rate->isEffectiveOn(new DateTimeImmutable('2025-12-31')));
Assert::false($rate->isEffectiveOn(new DateTimeImmutable('2027-01-01')));

$invalid = [
    static fn () => new TaxRate(0, 2, 'CZ', Percentage::fromBasisPoints(2100), $from, $to),
    static fn () => new TaxRate(10, 0, 'CZ', Percentage::fromBasisPoints(2100), $from, $to),
    static fn () => new TaxRate(10, 2, 'cz', Percentage::fromBasisPoints(2100), $from, $to),
    static fn () => new TaxRate(10, 2, 'CZ', Percentage::fromBasisPoints(-1), $from, $to),
    static fn () => new TaxRate(10, 2, 'CZ', Percentage::fromBasisPoints(2100), $to, $from),
];

foreach ($invalid as $factory) {
    Assert::exception($factory, InvalidArgumentException::class);
}

echo "OK\n";
?>
--EXPECT--
OK
