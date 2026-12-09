--TEST--
PriceHistoryQueryService includes the effective price at the beginning of the reference window
--FILE--
<?php

use App\Modules\Market\Api\MarketFacade;
use App\Modules\Pricing\Api\PriceHistoryReader;
use App\Modules\Pricing\Api\PriceSubjectType;
use App\Shared\Domain\Money\Currency;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$reader = $integration->container->getByType(PriceHistoryReader::class);
$marketFacade = $integration->container->getByType(MarketFacade::class);
$context = $marketFacade->resolveContext('CZ', new Currency('CZK', 2));

$variant = $integration->database->table('product_variant')->fetch();
Assert::notNull($variant);
$variantId = (int) $variant->id;

$start = new DateTimeImmutable('2026-11-15T00:00:00+00:00');
$end = new DateTimeImmutable('2026-12-01T00:00:00+00:00');
$points = $reader->findHistory(
    PriceSubjectType::VARIANT,
    $variantId,
    $context,
    $start,
    $end,
);

Assert::notSame([], $points);
Assert::true($points[0]->effectiveAt <= $start);
Assert::true($points[0]->historyRecordId > 0);
Assert::same(PriceSubjectType::VARIANT, $points[0]->subjectType);
Assert::same($variantId, $points[0]->subjectId);
Assert::same('CZK', $points[0]->amount->currency->code);
foreach ($points as $point) {
    Assert::true($point->effectiveAt <= $end);
}

echo "OK\n";
?>
--EXPECT--
OK
