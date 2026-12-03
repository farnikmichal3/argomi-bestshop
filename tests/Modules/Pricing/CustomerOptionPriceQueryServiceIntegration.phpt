--TEST--
CustomerOptionPriceQueryService maps signed surcharge, tax class and currency precisely
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Market\Api\MarketFacade;
use App\Modules\Pricing\Api\CustomerOptionPriceReader;
use App\Shared\Domain\Money\Currency;
use Nette\Database\Explorer;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
/** @var Explorer $database */
$database = $integration->database;
$reader = $integration->container->getByType(CustomerOptionPriceReader::class);
$currency = new Currency('EUR', 2);
$marketFacade = $integration->container->getByType(MarketFacade::class);
$czechContext = $marketFacade->resolveContext('CZ', $currency);
$token = bin2hex(random_bytes(5));

$connection = $database->getConnection();
$connection->beginTransaction();

try {
    $deMarket = $database->table('sales_market')->where('code', 'DE');
    $deMarket->update(['default_locale' => 'cs', 'is_active' => 1]);
    $germanContext = $marketFacade->resolveContext('DE', $currency);
    $taxClasses = $database->table('tax_class')->order('id ASC')->fetchAll();
    Assert::true(count($taxClasses) >= 1);
    $taxClassId = (int) array_values($taxClasses)[0]->id;

    $product = $database->table('product')->insert([
        'code' => 'test-option-price-' . $token,
        'status' => 'draft',
        'type' => 'physical',
        'tax_class_id' => $taxClassId,
    ]);
    $option = $database->table('product_option')->insert([
        'product_id' => $product->id,
        'code' => 'test_option',
        'type' => 'choice',
    ]);
    $value = $database->table('product_option_value')->insert([
        'product_option_id' => $option->id,
        'code' => 'test_value',
        'tax_class_id' => $taxClassId,
    ]);

    $database->table('option_value_price')->insert([
        'product_option_value_id' => $value->id,
        'sales_market_id' => $czechContext->marketId,
        'currency' => $currency->code,
        'delta_minor' => -12345,
        'tax_included' => 0,
    ]);

    $price = $reader->findPrice((int) $value->id, $czechContext);
    Assert::notNull($price);
    Assert::same((int) $value->id, $price->productOptionValueId);
    Assert::same($czechContext->marketId, $price->salesMarketId);
    Assert::same(-12345, $price->delta->minorAmount);
    Assert::same($currency, $price->delta->currency);
    Assert::same($taxClassId, $price->taxClassId);
    Assert::false($price->taxIncluded);

    $database->table('product_option_value')->where('id', $value->id)->update([
        'tax_class_id' => count($taxClasses) > 1 ? (int) array_values($taxClasses)[1]->id : $taxClassId,
    ]);
    $database->table('option_value_price')->where('product_option_value_id', $value->id)->where('sales_market_id', $czechContext->marketId)->update([
        'tax_included' => 1,
    ]);
    $updated = $reader->findPrice((int) $value->id, $czechContext);
    Assert::notNull($updated);
    Assert::same(count($taxClasses) > 1 ? (int) array_values($taxClasses)[1]->id : $taxClassId, $updated->taxClassId);
    Assert::true($updated->taxIncluded);

    Assert::same(null, $reader->findPrice(999999999, $czechContext));
    Assert::same(null, $reader->findPrice((int) $value->id, $germanContext), 'A CZ surcharge must not be visible in DE.');
    Assert::exception(
        static fn () => $reader->findPrice(0, $czechContext),
        InvalidArgumentException::class,
    );
    Assert::exception(
        static fn () => $reader->findPrice((int) $value->id, new MarketContext($czechContext->marketId, 'CZ', 'CZ', 'cs', new Currency('EUR', 3))),
        InvalidArgumentException::class,
    );
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
