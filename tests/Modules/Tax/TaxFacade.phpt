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
use App\Modules\Tax\Api\TaxRegistrationCatalogReader;
use App\Modules\Tax\Api\TaxProfileVersionReader;
use App\Modules\Tax\Api\TaxProfileOverviewReader;
use App\Modules\Tax\Api\TaxProfileDraftWriter;
use App\Modules\Tax\Api\TaxProfileRegistrationWriter;
use App\Modules\Tax\Api\TaxRegistrationUsage;
use App\Modules\Tax\Api\Dto\TaxProfileDraft;
use App\Modules\Tax\Api\Dto\TaxProfilePublicationValidation;
use App\Modules\Tax\Api\Dto\TaxProfilePublication;
use App\Modules\Tax\Api\TaxProfilePublicationWriter;
use App\Modules\Tax\Api\TaxProfilePublicationValidator;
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

$registrationCatalogReader = new class implements TaxRegistrationCatalogReader {
    public function findAll(): array
    {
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

$draftWriter = new class implements TaxProfileDraftWriter {
    public function createDraftProfile(MarketContext $marketContext, string $profileCode, string $scenarioCode, string $name, DateTimeImmutable $effectiveFrom, string $changeReason, int $adminUserId, bool $isEnabled = true): TaxProfileDraft
    {
        Assert::same('CZ', $marketContext->marketCode);
        return new TaxProfileDraft($profileCode, $scenarioCode, $name, 1, $isEnabled, $effectiveFrom, $changeReason);
    }

    public function createDraftVersion(MarketContext $marketContext, string $profileCode, DateTimeImmutable $effectiveFrom, string $changeReason, int $adminUserId, bool $isEnabled = true): TaxProfileDraft
    {
        return new TaxProfileDraft($profileCode, 'DOMESTIC_B2C_GOODS', 'Test', 2, $isEnabled, $effectiveFrom, $changeReason);
    }

    public function updateDraftVersion(MarketContext $marketContext, string $profileCode, int $versionNo, DateTimeImmutable $effectiveFrom, string $changeReason, int $adminUserId, bool $isEnabled): TaxProfileDraft
    {
        return new TaxProfileDraft($profileCode, 'DOMESTIC_B2C_GOODS', 'Test', $versionNo, $isEnabled, $effectiveFrom, $changeReason);
    }
};

$registrationWriter = new class implements TaxProfileRegistrationWriter {
    public function assign(MarketContext $marketContext, string $profileCode, int $versionNo, string $registrationPublicId, TaxRegistrationUsage $usage, int $adminUserId): void
    {
        Assert::same('CZ', $marketContext->marketCode);
        Assert::same('TEST_PROFILE', $profileCode);
        Assert::same(1, $versionNo);
        Assert::same('01J00000000000000000000000', $registrationPublicId);
        Assert::same(TaxRegistrationUsage::SellerVat, $usage);
        Assert::same(7, $adminUserId);
    }

    public function unassign(MarketContext $marketContext, string $profileCode, int $versionNo, string $registrationPublicId, TaxRegistrationUsage $usage, int $adminUserId): void
    {
        $this->assign($marketContext, $profileCode, $versionNo, $registrationPublicId, $usage, $adminUserId);
    }
};

$publicationValidator = new class implements TaxProfilePublicationValidator {
    public function validateDraft(MarketContext $marketContext, string $profileCode, int $versionNo): TaxProfilePublicationValidation
    {
        Assert::same('CZ', $marketContext->marketCode);
        Assert::same('TEST_PROFILE', $profileCode);
        Assert::same(1, $versionNo);
        return new TaxProfilePublicationValidation($profileCode, $versionNo, []);
    }
};

$publicationWriter = new class implements TaxProfilePublicationWriter {
    public function publishDraft(MarketContext $marketContext, string $profileCode, int $versionNo, int $adminUserId): TaxProfilePublication
    {
        Assert::same('CZ', $marketContext->marketCode);
        Assert::same('TEST_PROFILE', $profileCode);
        Assert::same(1, $versionNo);
        Assert::same(7, $adminUserId);
        return new TaxProfilePublication($profileCode, $versionNo, new DateTimeImmutable('2027-01-01'), new DateTimeImmutable('2026-12-04 10:00:00'), false);
    }
};

$facade = new TaxFacade($classReader, $rateReader, $calculator, $registrationReader, $registrationCatalogReader, $profileVersionReader, $profileOverviewReader, $draftWriter, $registrationWriter, $publicationValidator, $publicationWriter);

Assert::same($options, $facade->findTaxClassOptions());
Assert::true($facade->validateProfileDraft(new MarketContext(1, 'CZ', 'CZ', 'cs', new Currency('CZK', 2)), 'TEST_PROFILE', 1)->canPublish());
Assert::same('2027-01-01', $facade->publishProfileDraft(new MarketContext(1, 'CZ', 'CZ', 'cs', new Currency('CZK', 2)), 'TEST_PROFILE', 1, 7)->effectiveFrom->format('Y-m-d'));
Assert::same([], $facade->findProfileRegistrations(new MarketContext(1, 'CZ', 'CZ', 'cs', new Currency('CZK', 2)), 'TEST_PROFILE', 2));
$facade->assignRegistrationToDraft(new MarketContext(1, 'CZ', 'CZ', 'cs', new Currency('CZK', 2)), 'TEST_PROFILE', 1, '01J00000000000000000000000', TaxRegistrationUsage::SellerVat, 7);
$facade->unassignRegistrationFromDraft(new MarketContext(1, 'CZ', 'CZ', 'cs', new Currency('CZK', 2)), 'TEST_PROFILE', 1, '01J00000000000000000000000', TaxRegistrationUsage::SellerVat, 7);
Assert::same(null, $facade->findEffectiveProfile(new MarketContext(1, 'CZ', 'CZ', 'cs', new Currency('CZK', 2)), 'DOMESTIC_B2C_GOODS', new DateTimeImmutable('2026-12-04')));
Assert::same([], $facade->findProfileOverviews(new MarketContext(1, 'CZ', 'CZ', 'cs', new Currency('CZK', 2))));
$draft = $facade->createDraftProfile(new MarketContext(1, 'CZ', 'CZ', 'cs', new Currency('CZK', 2)), 'NEW_PROFILE', 'DOMESTIC_B2C_GOODS', 'Test profile', new DateTimeImmutable('2027-01-01'), 'Initial configuration', 7);
Assert::same(1, $draft->versionNo);
Assert::same('NEW_PROFILE', $draft->profileCode);
Assert::same(2, $facade->createDraftProfileVersion(new MarketContext(1, 'CZ', 'CZ', 'cs', new Currency('CZK', 2)), 'NEW_PROFILE', new DateTimeImmutable('2027-02-01'), 'Next version', 7)->versionNo);
Assert::same('2027-03-01', $facade->updateDraftProfileVersion(new MarketContext(1, 'CZ', 'CZ', 'cs', new Currency('CZK', 2)), 'NEW_PROFILE', 1, new DateTimeImmutable('2027-03-01'), 'Corrected draft', 7, false)->effectiveFrom->format('Y-m-d'));
Assert::same($rate, $facade->findEffectiveRate(1, 'CZ', $date));
Assert::same($roundedCalculation, $facade->calculateRoundedFromNet(new Money(100, new \App\Shared\Domain\Money\Currency('CZK', 2)), $rate));
Assert::same($roundedCalculation, $facade->calculateRoundedFromGross(new Money(121, new \App\Shared\Domain\Money\Currency('CZK', 2)), $rate));

echo "OK\n";
?>
--EXPECT--
OK
