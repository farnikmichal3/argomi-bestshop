--TEST--
TaxRateQueryService resolves the unique tax rate for country and inclusive validity date
--FILE--
<?php

use App\Modules\Tax\Api\TaxRateReader;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
/** @var TaxRateReader $reader */
$reader = $integration->container->getByType(TaxRateReader::class);

$standard = $reader->findEffectiveRate(1, 'CZ', new DateTimeImmutable('2026-01-01'));
Assert::notNull($standard);
Assert::same(1, $standard->id);
Assert::same(1, $standard->taxClassId);
Assert::same('CZ', $standard->countryCode);
Assert::same(2100, $standard->rate->toBasisPoints());
Assert::same('21.00', $standard->rate->toPercentString());
Assert::same('2024-01-01', $standard->validFrom->format('Y-m-d'));
Assert::same(null, $standard->validTo);
Assert::same(null, $reader->findEffectiveRate(1, 'CZ', new DateTimeImmutable('2023-12-31')));
Assert::notNull($reader->findEffectiveRate(1, 'CZ', new DateTimeImmutable('2024-01-01')));
Assert::notNull($reader->findEffectiveRate(1, 'CZ', new DateTimeImmutable('2024-01-02')));

$reduced = $reader->findEffectiveRate(2, 'CZ', new DateTimeImmutable('2024-01-01'));
Assert::notNull($reduced);
Assert::same(1200, $reduced->rate->toBasisPoints());
Assert::same('12.00', $reduced->rate->toPercentString());
Assert::same('2024-01-01', $reduced->validFrom->format('Y-m-d'));
Assert::same(null, $reduced->validTo);
Assert::same(null, $reader->findEffectiveRate(2, 'CZ', new DateTimeImmutable('2023-12-31')));
Assert::notNull($reader->findEffectiveRate(2, 'CZ', new DateTimeImmutable('2024-01-01')));
Assert::notNull($reader->findEffectiveRate(2, 'CZ', new DateTimeImmutable('2024-01-02')));
Assert::same(null, $reader->findEffectiveRate(1, 'DE', new DateTimeImmutable('2026-01-01')));

Assert::exception(
    static fn () => $reader->findEffectiveRate(0, 'CZ', new DateTimeImmutable('2026-01-01')),
    InvalidArgumentException::class,
);
Assert::exception(
    static fn () => $reader->findEffectiveRate(1, 'cz', new DateTimeImmutable('2026-01-01')),
    InvalidArgumentException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
