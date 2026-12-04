--TEST--
TaxFacade delegates tax-class options and effective-rate lookups to narrow reader contracts
--FILE--
<?php

use App\Modules\Tax\Api\Dto\TaxClassOption;
use App\Modules\Tax\Api\Dto\TaxCalculation;
use App\Modules\Tax\Api\Dto\RoundedTaxCalculation;
use App\Modules\Tax\Api\TaxCalculator;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\Money;
use App\Modules\Tax\Api\Dto\TaxRate;
use App\Modules\Tax\Api\TaxClassOptionReader;
use App\Modules\Tax\Api\TaxFacade;
use App\Modules\Tax\Api\TaxRateReader;
use App\Modules\Tax\Api\TaxProfileRegistrationReader;
use App\Modules\Tax\Api\TaxProfileVersionReader;
use App\Modules\Tax\Api\TaxProfileOverviewReader;
use App\Modules\Tax\Api\Dto\TaxProfileVersion;
use App\Modules\Market\Api\Dto\MarketContext;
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

$roundedCalculation = new RoundedTaxCalculation(
    new Money(100, new \App\Shared\Domain\Money\Currency('CZK', 2)),
    new Money(21, new \App\Shared\Domain\Money\Currency('CZK', 2)),
    new Money(121, new \App\Shared\Domain\Money\Currency('CZK', 2)),
);
$calculator = new class($roundedCalculation) implements TaxCalculator {
    public function __construct(private RoundedTaxCalculation $roundedCalculation) {}

    public function calculateFromNet(Money $net, TaxRate $rate): TaxCalculation
    {
        throw new LogicException('Not used.');
    }

    public function calculateFromGross(Money $gross, TaxRate $rate): TaxCalculation
    {
        throw new LogicException('Not used.');
    }

    public function calculateRoundedFromNet(Money $net, TaxRate $rate): RoundedTaxCalculation
    {
        return $this->roundedCalculation;
    }

    public function calculateRoundedFromGross(Money $gross, TaxRate $rate): RoundedTaxCalculation
    {
        return $this->roundedCalculation;
    }
};

$registrationReader = new class implements TaxProfileRegistrationReader {
    public function findForProfileVersion(MarketContext $marketContext, string $profileCode, int $versionNo): array
    {
        Assert::same('CZ', $marketContext->marketCode);
        Assert::same('TEST_PROFILE', $profileCode);
        Assert::same(2, $versionNo);
        return [];
    }
};

$profileVersionReader = new class implements TaxProfileVersionReader {
    public function findEffective(MarketContext $marketContext, string $scenarioCode, DateTimeImmutable $effectiveDate): ?TaxProfileVersion
    {
        Assert::same('CZ', $marketContext->marketCode);
        Assert::same('DOMESTIC_B2C_GOODS', $scenarioCode);
        Assert::same('2026-12-04', $effectiveDate->format('Y-m-d'));
        return null;
    }
};

$profileOverviewReader = new class implements TaxProfileOverviewReader {
    public function findForMarket(MarketContext $marketContext): array
    {
        Assert::same('CZ', $marketContext->marketCode);
        return [];
    }
};

$facade = new TaxFacade($classReader, $rateReader, $calculator, $registrationReader, $profileVersionReader, $profileOverviewReader);

Assert::same($options, $facade->findTaxClassOptions());
Assert::same([], $facade->findProfileRegistrations(new MarketContext(1, 'CZ', 'CZ', 'cs', new Currency('CZK', 2)), 'TEST_PROFILE', 2));
Assert::same(null, $facade->findEffectiveProfile(new MarketContext(1, 'CZ', 'CZ', 'cs', new Currency('CZK', 2)), 'DOMESTIC_B2C_GOODS', new DateTimeImmutable('2026-12-04')));
Assert::same([], $facade->findProfileOverviews(new MarketContext(1, 'CZ', 'CZ', 'cs', new Currency('CZK', 2))));
Assert::same($rate, $facade->findEffectiveRate(1, 'CZ', $date));
Assert::same($roundedCalculation, $facade->calculateRoundedFromNet(new Money(100, new \App\Shared\Domain\Money\Currency('CZK', 2)), $rate));
Assert::same($roundedCalculation, $facade->calculateRoundedFromGross(new Money(121, new \App\Shared\Domain\Money\Currency('CZK', 2)), $rate));

echo "OK\n";
?>
--EXPECT--
OK
