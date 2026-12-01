--TEST--
TaxFacade delegates tax-class options and effective-rate lookups to narrow reader contracts
--FILE--
<?php

use App\Modules\Tax\Api\Dto\TaxClassOption;
use App\Modules\Tax\Api\Dto\TaxCalculation;
use App\Modules\Tax\Api\TaxCalculator;
use App\Shared\Domain\Money\Money;
use App\Modules\Tax\Api\Dto\TaxRate;
use App\Modules\Tax\Api\TaxClassOptionReader;
use App\Modules\Tax\Api\TaxFacade;
use App\Modules\Tax\Api\TaxRateReader;
use App\Shared\Domain\Percentage\Percentage;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$options = [
    new TaxClassOption(1, 'standard', 'Standardní'),
    new TaxClassOption(2, 'reduced', 'Snížená'),
];
$date = new DateTimeImmutable('2026-01-01');
$rate = new TaxRate(
    1,
    1,
    'CZ',
    Percentage::fromBasisPoints(2100),
    new DateTimeImmutable('2024-01-01'),
    null,
);

$classReader = new class($options) implements TaxClassOptionReader {
    /** @param list<TaxClassOption> $options */
    public function __construct(private array $options) {}

    public function findOptions(): array
    {
        return $this->options;
    }
};

$rateReader = new class($rate) implements TaxRateReader {
    public function __construct(private TaxRate $rate) {}

    public function findEffectiveRate(int $taxClassId, string $countryCode, DateTimeImmutable $date): ?TaxRate
    {
        Assert::same(1, $taxClassId);
        Assert::same('CZ', $countryCode);
        Assert::same('2026-01-01', $date->format('Y-m-d'));

        return $this->rate;
    }
};

$calculator = new class implements TaxCalculator {
    public function calculateFromNet(Money $net, TaxRate $rate): TaxCalculation
    {
        throw new LogicException('Not used.');
    }

    public function calculateFromGross(Money $gross, TaxRate $rate): TaxCalculation
    {
        throw new LogicException('Not used.');
    }

    public function calculateRoundedFromNet(Money $net, TaxRate $rate): \\App\\Modules\\Tax\\Api\\Dto\\RoundedTaxCalculation
    {
        throw new LogicException('Not used.');
    }

    public function calculateRoundedFromGross(Money $gross, TaxRate $rate): \\App\\Modules\\Tax\\Api\\Dto\\RoundedTaxCalculation
    {
        throw new LogicException('Not used.');
    }
};

$facade = new TaxFacade($classReader, $rateReader, $calculator);

Assert::same($options, $facade->findTaxClassOptions());
Assert::same($rate, $facade->findEffectiveRate(1, 'CZ', $date));

echo "OK\n";
?>
--EXPECT--
OK
