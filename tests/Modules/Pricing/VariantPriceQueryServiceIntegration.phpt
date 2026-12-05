--TEST--
VariantPriceQueryService maps the exact stored amount and currency to Money
--FILE--
<?php

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Market\Api\MarketFacade;
use App\Modules\Pricing\Api\PriceSubjectType;
use App\Modules\Pricing\Api\PriceUnavailableException;
use App\Modules\Pricing\Api\VariantPriceReader;
use App\Shared\Domain\Money\Currency;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$reader = $integration->container->getByType(VariantPriceReader::class);
$connection = $integration->database->getConnection();
$currency = new Currency('EUR', 2);
$marketFacade = $integration->container->getByType(MarketFacade::class);
$czechContext = $marketFacade->resolveContext('CZ', $currency);
$variantId = 1;

$connection->beginTransaction();

try {
    $deMarket = $integration->database->table('sales_market')->where('code', 'DE');
    $deMarket->update(['default_locale' => 'cs', 'is_active' => 1]);
    $germanContext = $marketFacade->resolveContext('DE', $currency);
    // Test běží v transakci a po sobě uklidí i případnou původní testovací cenu.
    $integration->database->table('variant_price')
        ->where('product_variant_id', $variantId)
        ->where('sales_market_id', $czechContext->marketId)
        ->where('currency', $currency->code)
        ->delete();

    $integration->database->table('variant_price')->insert([
        'product_variant_id' => $variantId,
        'sales_market_id' => $czechContext->marketId,
        'currency' => $currency->code,
        'amount_minor' => 123456789,
        'tax_included' => 1,
    ]);

    $price = $reader->findPrice($variantId, $czechContext);
    Assert::notNull($price);
    Assert::same($variantId, $price->productVariantId);
    Assert::same($czechContext->marketId, $price->salesMarketId);
    Assert::same(123456789, $price->amount->minorAmount);
    Assert::same($currency, $price->amount->currency);
    Assert::true($price->taxIncluded);

    $integration->database->table('variant_price')
        ->where('product_variant_id', $variantId)
        ->where('sales_market_id', $czechContext->marketId)
        ->where('currency', $currency->code)
        ->update(['tax_included' => 0]);

    $netPrice = $reader->findPrice($variantId, $czechContext);
    Assert::notNull($netPrice);
    Assert::false($netPrice->taxIncluded);

    /** @var PriceUnavailableException $missingVariant */
    $missingVariant = Assert::exception(
        static fn () => $reader->findPrice(999999999, $czechContext),
        PriceUnavailableException::class,
    );
    Assert::same(PriceSubjectType::VARIANT, $missingVariant->subjectType);
    Assert::same(999999999, $missingVariant->subjectId);
    Assert::same($czechContext, $missingVariant->marketContext);

    /** @var PriceUnavailableException $missingGermanPrice */
    $missingGermanPrice = Assert::exception(
        static fn () => $reader->findPrice($variantId, $germanContext),
        PriceUnavailableException::class,
    );
    Assert::same($variantId, $missingGermanPrice->subjectId);
    Assert::same($germanContext, $missingGermanPrice->marketContext);
    Assert::exception(
        static fn () => $reader->findPrice($variantId, new MarketContext($czechContext->marketId, 'CZ', 'CZ', 'cs', new Currency('EUR', 3))),
        InvalidArgumentException::class,
    );
    Assert::exception(
        static fn () => $reader->findPrice(0, $czechContext),
        InvalidArgumentException::class,
    );
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
