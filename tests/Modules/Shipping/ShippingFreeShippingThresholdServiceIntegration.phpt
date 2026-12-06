--TEST--
Shipping evaluates the configured free-shipping threshold using an explicit eligible subtotal and market context
--FILE--
<?php

use App\Modules\Market\Api\MarketFacade;
use App\Modules\Shipping\Api\Dto\FreeShippingThresholdStatus;
use App\Modules\Shipping\Api\ShippingFacade;
use App\Modules\Shipping\Api\ShippingPriceUnavailableException;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\CurrencyMismatchException;
use App\Shared\Domain\Money\Money;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$shipping = $integration->container->getByType(ShippingFacade::class);
$markets = $integration->container->getByType(MarketFacade::class);
$database = $integration->database;
$connection = $database->getConnection();

$connection->beginTransaction();

try {
    $market = $markets->resolveContext('CZ', new Currency('CZK', 2));

    $methodWithThreshold = $database->table('shipping_method')->insert([
        'code' => 'free-shipping-threshold',
        'tax_class_id' => 1,
        'is_active' => 1,
        'sort_order' => 999,
    ]);
    $methodId = (int) $methodWithThreshold->id;

    $database->table('shipping_method_price')->insert([
        'shipping_method_id' => $methodId,
        'sales_market_id' => $market->marketId,
        'currency' => 'CZK',
        'amount_minor' => 9900,
        'tax_included' => 1,
        'free_from_minor' => 100000,
    ]);

    $below = $shipping->evaluateFreeShippingThreshold($methodId, $market, new Money(99999, new Currency('CZK', 2)));
    Assert::same(FreeShippingThresholdStatus::NOT_REACHED, $below->status);
    Assert::same(100000, $below->threshold?->minorAmount);

    $atBoundary = $shipping->evaluateFreeShippingThreshold($methodId, $market, new Money(100000, new Currency('CZK', 2)));
    Assert::same(FreeShippingThresholdStatus::REACHED, $atBoundary->status);

    $above = $shipping->evaluateFreeShippingThreshold($methodId, $market, new Money(100001, new Currency('CZK', 2)));
    Assert::same(FreeShippingThresholdStatus::REACHED, $above->status);
    Assert::same($market->marketId, $above->salesMarketId);

    // Stejná metoda musí mít samostatnou hranici pro každý trh, i při stejné měně.
    $czechEur = $markets->resolveContext('CZ', new Currency('EUR', 2));
    $database->table('sales_market')->where('code', 'DE')->update([
        'default_locale' => 'en',
        'is_active' => 1,
    ]);
    $germanEur = $markets->resolveContext('DE', new Currency('EUR', 2));

    $database->table('shipping_method_price')->insert([
        'shipping_method_id' => $methodId,
        'sales_market_id' => $czechEur->marketId,
        'currency' => 'EUR',
        'amount_minor' => 499,
        'tax_included' => 1,
        'free_from_minor' => 5000,
    ]);
    $database->table('shipping_method_price')->insert([
        'shipping_method_id' => $methodId,
        'sales_market_id' => $germanEur->marketId,
        'currency' => 'EUR',
        'amount_minor' => 599,
        'tax_included' => 1,
        'free_from_minor' => 10000,
    ]);

    $czechEurAssessment = $shipping->evaluateFreeShippingThreshold(
        $methodId,
        $czechEur,
        new Money(6000, new Currency('EUR', 2)),
    );
    $germanEurAssessment = $shipping->evaluateFreeShippingThreshold(
        $methodId,
        $germanEur,
        new Money(6000, new Currency('EUR', 2)),
    );
    Assert::same(5000, $czechEurAssessment->threshold?->minorAmount);
    Assert::same(10000, $germanEurAssessment->threshold?->minorAmount);
    Assert::same(FreeShippingThresholdStatus::REACHED, $czechEurAssessment->status);
    Assert::same(FreeShippingThresholdStatus::NOT_REACHED, $germanEurAssessment->status);
    Assert::same($czechEur->marketId, $czechEurAssessment->salesMarketId);
    Assert::same($germanEur->marketId, $germanEurAssessment->salesMarketId);

    Assert::exception(
        static fn () => $shipping->evaluateFreeShippingThreshold(
            $methodId,
            $market,
            new Money(100000, new Currency('EUR', 2)),
        ),
        CurrencyMismatchException::class,
    );

    Assert::exception(
        static fn () => $shipping->evaluateFreeShippingThreshold($methodId, $market, new Money(-1, new Currency('CZK', 2))),
        InvalidArgumentException::class,
    );

    $methodWithoutThreshold = $database->table('shipping_method')->insert([
        'code' => 'no-free-shipping-threshold',
        'tax_class_id' => 1,
        'is_active' => 1,
        'sort_order' => 1000,
    ]);
    $methodWithoutThresholdId = (int) $methodWithoutThreshold->id;

    $database->table('shipping_method_price')->insert([
        'shipping_method_id' => $methodWithoutThresholdId,
        'sales_market_id' => $market->marketId,
        'currency' => 'CZK',
        'amount_minor' => 5000,
        'tax_included' => 1,
        'free_from_minor' => null,
    ]);

    $notConfigured = $shipping->evaluateFreeShippingThreshold(
        $methodWithoutThresholdId,
        $market,
        new Money(5000, new Currency('CZK', 2)),
    );
    Assert::same(FreeShippingThresholdStatus::NOT_CONFIGURED, $notConfigured->status);
    Assert::same(null, $notConfigured->threshold);

    $methodWithoutPrice = $database->table('shipping_method')->insert([
        'code' => 'shipping-method-without-price',
        'tax_class_id' => 1,
        'is_active' => 1,
        'sort_order' => 1001,
    ]);
    $methodWithoutPriceId = (int) $methodWithoutPrice->id;

    Assert::exception(
        static fn () => $shipping->evaluateFreeShippingThreshold(
            $methodWithoutPriceId,
            $market,
            new Money(5000, new Currency('CZK', 2)),
        ),
        ShippingPriceUnavailableException::class,
    );
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
