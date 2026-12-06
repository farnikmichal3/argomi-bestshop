--TEST--
Pricing demo catalog exposes exact CZK and EUR prices only in the configured CZ market
--FILE--
<?php

use App\Modules\Market\Api\MarketFacade;
use App\Modules\Pricing\Api\PriceUnavailableException;
use App\Modules\Pricing\Api\PricingFacade;
use App\Shared\Domain\Money\Currency;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$pricing = $integration->container->getByType(PricingFacade::class);
$markets = $integration->container->getByType(MarketFacade::class);
$database = $integration->database;
$connection = $database->getConnection();

$connection->beginTransaction();

try {
    $database->table('sales_market')->where('code', 'DE')->update([
        'default_locale' => 'en',
        'is_active' => 1,
    ]);

    $czk = $markets->resolveContext('CZ', new Currency('CZK', 2));
    $eur = $markets->resolveContext('CZ', new Currency('EUR', 2));
    $germanEur = $markets->resolveContext('DE', new Currency('EUR', 2));

    // Demo katalog: 15 variant, každá má samostatnou cenu v CZK i EUR.
    $expectedVariantPrices = [
        1 => [39900, 1690],
        2 => [39900, 1690],
        3 => [39900, 1690],
        4 => [39900, 1690],
        5 => [39900, 1690],
        6 => [39900, 1690],
        7 => [14900, 599],
        8 => [19900, 799],
        9 => [19900, 799],
        10 => [9900, 399],
        11 => [12900, 499],
        12 => [69900, 2790],
        13 => [89900, 3590],
        14 => [119900, 4790],
        15 => [149900, 5990],
    ];

    foreach ($expectedVariantPrices as $variantId => [$expectedCzk, $expectedEur]) {
        $czkPrice = $pricing->findVariantPrice($variantId, $czk);
        Assert::same($variantId, $czkPrice->productVariantId);
        Assert::same($czk->marketId, $czkPrice->salesMarketId);
        Assert::same($expectedCzk, $czkPrice->amount->minorAmount);
        Assert::same('CZK', $czkPrice->amount->currency->code);
        Assert::same(2, $czkPrice->amount->currency->minorUnits);

        $eurPrice = $pricing->findVariantPrice($variantId, $eur);
        Assert::same($variantId, $eurPrice->productVariantId);
        Assert::same($eur->marketId, $eurPrice->salesMarketId);
        Assert::same($expectedEur, $eurPrice->amount->minorAmount);
        Assert::same('EUR', $eurPrice->amount->currency->code);
        Assert::same(2, $eurPrice->amount->currency->minorUnits);

        // Stejná měna EUR na německém trhu nikdy nesmí použít českou cenu.
        Assert::exception(
            static fn () => $pricing->findVariantPrice($variantId, $germanEur),
            PriceUnavailableException::class,
        );
    }

    // Zákaznické volby mají vlastní cenový rozdíl, včetně nulové a kladné hodnoty.
    $expectedOptionPrices = [
        1 => [0, 0],
        2 => [12000, 490],
    ];

    foreach ($expectedOptionPrices as $optionValueId => [$expectedCzk, $expectedEur]) {
        $czkPrice = $pricing->findCustomerOptionPrice($optionValueId, $czk);
        Assert::same($optionValueId, $czkPrice->productOptionValueId);
        Assert::same($czk->marketId, $czkPrice->salesMarketId);
        Assert::same($expectedCzk, $czkPrice->delta->minorAmount);
        Assert::same('CZK', $czkPrice->delta->currency->code);

        $eurPrice = $pricing->findCustomerOptionPrice($optionValueId, $eur);
        Assert::same($optionValueId, $eurPrice->productOptionValueId);
        Assert::same($eur->marketId, $eurPrice->salesMarketId);
        Assert::same($expectedEur, $eurPrice->delta->minorAmount);
        Assert::same('EUR', $eurPrice->delta->currency->code);

        Assert::exception(
            static fn () => $pricing->findCustomerOptionPrice($optionValueId, $germanEur),
            PriceUnavailableException::class,
        );
    }

    // Kalkulace zachová měnu kontextu a sečte částky výhradně v minor units.
    $czkConfigured = $pricing->calculateConfiguredUnitPrice(1, [2], $czk);
    Assert::same(51900, $czkConfigured->nominalTotal->minorAmount);
    Assert::same('CZK', $czkConfigured->nominalTotal->currency->code);

    $eurConfigured = $pricing->calculateConfiguredUnitPrice(1, [2], $eur);
    Assert::same(2180, $eurConfigured->nominalTotal->minorAmount);
    Assert::same('EUR', $eurConfigured->nominalTotal->currency->code);
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
