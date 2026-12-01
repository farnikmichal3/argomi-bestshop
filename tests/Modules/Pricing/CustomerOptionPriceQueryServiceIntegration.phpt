--TEST--
CustomerOptionPriceQueryService maps signed surcharge, tax class and currency precisely
--FILE--
<?php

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
$currency = new Currency('CZK', 2);
$token = bin2hex(random_bytes(5));

$connection = $database->getConnection();
$connection->beginTransaction();

try {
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
        'currency' => $currency->code,
        'delta_minor' => -12345,
        'tax_included' => 0,
    ]);

    $price = $reader->findPrice((int) $value->id, $currency);
    Assert::notNull($price);
    Assert::same((int) $value->id, $price->productOptionValueId);
    Assert::same(-12345, $price->delta->minorAmount);
    Assert::same($currency, $price->delta->currency);
    Assert::same($taxClassId, $price->taxClassId);
    Assert::false($price->taxIncluded);

    $database->table('product_option_value')->where('id', $value->id)->update([
        'tax_class_id' => count($taxClasses) > 1 ? (int) array_values($taxClasses)[1]->id : $taxClassId,
    ]);
    $database->table('option_value_price')->where('product_option_value_id', $value->id)->update([
        'tax_included' => 1,
    ]);
    $updated = $reader->findPrice((int) $value->id, $currency);
    Assert::notNull($updated);
    Assert::same(count($taxClasses) > 1 ? (int) array_values($taxClasses)[1]->id : $taxClassId, $updated->taxClassId);
    Assert::true($updated->taxIncluded);

    Assert::same(null, $reader->findPrice(999999999, $currency));
    Assert::exception(
        static fn () => $reader->findPrice(0, $currency),
        InvalidArgumentException::class,
    );
    Assert::exception(
        static fn () => $reader->findPrice((int) $value->id, new Currency('CZK', 3)),
        InvalidArgumentException::class,
    );
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
