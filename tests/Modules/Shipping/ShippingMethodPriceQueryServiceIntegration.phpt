--TEST--
ShippingFacade reads only exact active method prices for the supplied market and currency
--FILE--
<?php

use App\Modules\Market\Api\MarketFacade;
use App\Modules\Shipping\Api\ShippingFacade;
use App\Modules\Shipping\Api\ShippingMethodUnavailableException;
use App\Modules\Shipping\Api\ShippingPriceUnavailableException;
use App\Shared\Domain\Money\Currency;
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
    $czechEur = $markets->resolveContext('CZ', new Currency('EUR', 2));
    $czechCzk = $markets->resolveContext('CZ', new Currency('CZK', 2));

    $method = $database->table('shipping_method')->insert([
        'code' => 'test-shipping-method',
        'tax_class_id' => 1,
        'is_active' => 1,
        'sort_order' => 999,
    ]);
    $methodId = (int) $method->id;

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
        'sales_market_id' => $czechCzk->marketId,
        'currency' => 'CZK',
        'amount_minor' => 12900,
        'tax_included' => 0,
        'free_from_minor' => null,
    ]);

    $eurPrice = $shipping->findMethodPrice($methodId, $czechEur);
    Assert::same($methodId, $eurPrice->shippingMethodId);
    Assert::same('test-shipping-method', $eurPrice->shippingMethodCode);
    Assert::same($czechEur->marketId, $eurPrice->salesMarketId);
    Assert::same(499, $eurPrice->amount->minorAmount);
    Assert::same('EUR', $eurPrice->amount->currency->code);
    Assert::true($eurPrice->taxIncluded);
    Assert::notNull($eurPrice->freeFromAmount);
    Assert::same(5000, $eurPrice->freeFromAmount->minorAmount);
    Assert::same('EUR', $eurPrice->freeFromAmount->currency->code);

    $czkPrice = $shipping->findMethodPrice($methodId, $czechCzk);
    Assert::same(12900, $czkPrice->amount->minorAmount);
    Assert::same('CZK', $czkPrice->amount->currency->code);
    Assert::false($czkPrice->taxIncluded);
    Assert::same(null, $czkPrice->freeFromAmount);

    // Cena v CZ/EUR se nesmí zpřístupnit jako cena v DE/EUR.
    $germanMarket = $database->table('sales_market')->where('code', 'DE');
    $germanMarket->update([
        'default_locale' => 'en',
        'is_active' => 1,
    ]);
    $germanEur = $markets->resolveContext('DE', new Currency('EUR', 2));
    Assert::exception(
        static fn () => $shipping->findMethodPrice($methodId, $germanEur),
        ShippingPriceUnavailableException::class,
    );

    Assert::exception(
        static fn () => $shipping->findMethodPrice(0, $czechEur),
        InvalidArgumentException::class,
    );

    $database->table('shipping_method')->where('id', $methodId)->update(['is_active' => 0]);
    Assert::exception(
        static fn () => $shipping->findMethodPrice($methodId, $czechEur),
        ShippingMethodUnavailableException::class,
    );
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
