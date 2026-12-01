--TEST--
VariantPriceQueryService maps the exact stored amount and currency to Money
--FILE--
<?php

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
$currency = new Currency('CZK', 2);
$variantId = 1;

$connection->beginTransaction();

try {
    // Test běží v transakci a po sobě uklidí i případnou původní testovací cenu.
    $integration->database->table('variant_price')
        ->where('product_variant_id', $variantId)
        ->where('currency', $currency->code)
        ->delete();

    $integration->database->table('variant_price')->insert([
        'product_variant_id' => $variantId,
        'currency' => $currency->code,
        'amount_minor' => 123456789,
        'tax_included' => 1,
    ]);

    $price = $reader->findPrice($variantId, $currency);
    Assert::notNull($price);
    Assert::same($variantId, $price->productVariantId);
    Assert::same(123456789, $price->amount->minorAmount);
    Assert::same($currency, $price->amount->currency);
    Assert::true($price->taxIncluded);

    $integration->database->table('variant_price')
        ->where('product_variant_id', $variantId)
        ->where('currency', $currency->code)
        ->update(['tax_included' => 0]);

    $netPrice = $reader->findPrice($variantId, $currency);
    Assert::notNull($netPrice);
    Assert::false($netPrice->taxIncluded);

    Assert::same(null, $reader->findPrice(999999999, $currency));
    Assert::exception(
        static fn () => $reader->findPrice($variantId, new Currency('CZK', 3)),
        InvalidArgumentException::class,
    );
    Assert::exception(
        static fn () => $reader->findPrice(0, $currency),
        InvalidArgumentException::class,
    );
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
