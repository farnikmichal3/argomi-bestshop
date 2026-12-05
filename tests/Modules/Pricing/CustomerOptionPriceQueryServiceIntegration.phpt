--TEST--
CustomerOptionPriceQueryService maps signed surcharge and currency precisely
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Market\Api\MarketFacade;
use App\Modules\Pricing\Api\CustomerOptionPriceReader;
use App\Modules\Pricing\Api\PriceSubjectType;
use App\Modules\Pricing\Api\PriceUnavailableException;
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
    $taxClass = $database->table('tax_class')->order('id ASC')->fetch();
    Assert::notNull($taxClass);
    $taxClassId = (int) $taxClass->id;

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
    Assert::false(property_exists($price, 'taxClassId'), 'Pricing DTO must not expose Catalog tax classification.');
    Assert::false($price->taxIncluded);

    // Daňová třída a supply role jsou mimo Pricing; změna Catalogu nesmí měnit cenové DTO.
    $database->table('product_option_value')->where('id', $value->id)->update([
        'tax_class_id' => $taxClassId,
        'tax_supply_role' => 'INDEPENDENT_SUPPLY',
    ]);
    $database->table('option_value_price')->where('product_option_value_id', $value->id)->where('sales_market_id', $czechContext->marketId)->update([
        'tax_included' => 1,
    ]);
    $updated = $reader->findPrice((int) $value->id, $czechContext);
    Assert::notNull($updated);
    Assert::false(property_exists($updated, 'taxClassId'), 'Pricing DTO must stay independent from Catalog tax classification.');
    Assert::true($updated->taxIncluded);

    /** @var PriceUnavailableException $missingOption */
    $missingOption = Assert::exception(
        static fn () => $reader->findPrice(999999999, $czechContext),
        PriceUnavailableException::class,
    );
    Assert::same(PriceSubjectType::CUSTOMER_OPTION_VALUE, $missingOption->subjectType);
    Assert::same(999999999, $missingOption->subjectId);
    Assert::same($czechContext, $missingOption->marketContext);

    /** @var PriceUnavailableException $missingGermanOptionPrice */
    $missingGermanOptionPrice = Assert::exception(
        static fn () => $reader->findPrice((int) $value->id, $germanContext),
        PriceUnavailableException::class,
    );
    Assert::same((int) $value->id, $missingGermanOptionPrice->subjectId);
    Assert::same($germanContext, $missingGermanOptionPrice->marketContext);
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
