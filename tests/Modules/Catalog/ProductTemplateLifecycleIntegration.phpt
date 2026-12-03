--TEST--
Product templates create clean draft products without commercial data
--FILE--
<?php

use App\Modules\Catalog\Api\CatalogPermission;
use App\Modules\Catalog\Application\ProductLifecycleRepository;
use App\Modules\Catalog\Application\ProductLifecycleService;
use App\Modules\Catalog\Domain\Product\ProductStatus;
use App\Modules\Market\Api\MarketFacade;
use App\Shared\Domain\Money\Currency;
use App\Shared\Application\Transaction\Transaction;
use Nette\Database\Explorer;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);
require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$connection = $integration->database->getConnection();
$connection->beginTransaction();
/** @var Explorer $database */
$database = $integration->database;
/** @var ProductLifecycleRepository $repository */
$repository = $integration->container->getByType(ProductLifecycleRepository::class);
/** @var Transaction $transaction */
$transaction = $integration->container->getByType(Transaction::class);
$permission = new class implements CatalogPermission {
    public function canView(): bool { return true; }
    public function canManage(): bool { return true; }
};
$service = new ProductLifecycleService($repository, $transaction, $permission);

$token = bin2hex(random_bytes(6));
$taxClass = $database->table('tax_class')->order('id ASC')->fetch();
Assert::notNull($taxClass);
$source = $database->table('product')->insert([
    'code' => 'f5-40-template-' . $token,
    'status' => 'draft',
    'type' => 'physical',
    'tax_class_id' => $taxClass->id,
]);
$sourceId = (int) $source->id;
$database->table('product_translation')->insert([
    'product_id' => $sourceId,
    'locale' => 'cs',
    'name' => 'Šablona test ' . $token,
    'slug' => 'f5-40-template-' . $token,
]);
$variant = $database->table('product_variant')->insert([
    'product_id' => $sourceId,
    'sku' => 'F540-' . strtoupper($token),
    'ean' => '859' . str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT),
    'combination_hash' => hash('sha256', 'f5-40-' . $token),
    'is_default' => 1,
    'is_active' => 1,
    'weight_g' => 120,
]);
$variantId = (int) $variant->id;
$currency = $database->table('currency')->order('code ASC')->fetch();
Assert::notNull($currency);
$marketContext = $integration->container->getByType(MarketFacade::class)->resolveContext(
    'CZ',
    new Currency((string) $currency->code, (int) $currency->minor_units),
);
$database->table('variant_price')->insert([
    'product_variant_id' => $variantId,
    'sales_market_id' => $marketContext->marketId,
    'currency' => $currency->code,
    'amount_minor' => 4599,
    'tax_included' => 1,
]);
$database->table('stock_item')->insert([
    'product_variant_id' => $variantId,
    'track_stock' => 1,
    'allow_backorder' => 0,
    'quantity_on_hand' => '42.000',
    'quantity_reserved' => '7.000',
]);

Assert::false($repository->isTemplate($sourceId));
$service->markAsTemplate($sourceId);
Assert::true($repository->isTemplate($sourceId));
Assert::same(ProductStatus::Draft, $repository->findStatus($sourceId));
Assert::exception(
    fn () => $service->archive($sourceId),
    InvalidArgumentException::class,
);

$copyId = $service->createCopyFromTemplate($sourceId);
Assert::true($copyId > 0);
Assert::notSame($sourceId, $copyId);
$copy = $database->table('product')->get($copyId);
Assert::notNull($copy);
Assert::same('draft', $copy->status);
Assert::contains('-copy', $copy->code);
Assert::false($repository->isTemplate($copyId));

$translation = $database->table('product_translation')
    ->where('product_id', $copyId)
    ->where('locale', 'cs')
    ->fetch();
Assert::notNull($translation);
Assert::same('Šablona test ' . $token, $translation->name);

$copyVariant = $database->table('product_variant')->where('product_id', $copyId)->fetch();
Assert::notNull($copyVariant);
Assert::null($copyVariant->ean);
Assert::contains('COPY-' . $copyId . '-', $copyVariant->sku);
Assert::same(0, (int) $copyVariant->is_active);
Assert::same(1, (int) $copyVariant->is_default);
Assert::same(120, (int) $copyVariant->weight_g);
Assert::same(0, $database->table('variant_price')
    ->where('product_variant_id', $copyVariant->id)->count('*'));
Assert::same(0, $database->table('product_image')
    ->where('product_id', $copyId)->count('*'));

$stock = $database->table('stock_item')->where('product_variant_id', $copyVariant->id)->fetch();
Assert::notNull($stock);
Assert::same(1, (int) $stock->track_stock);
Assert::same(0, (int) $stock->allow_backorder);
Assert::same('0', (string) $stock->quantity_on_hand);
Assert::same('0', (string) $stock->quantity_reserved);

$service->removeTemplate($sourceId);
Assert::false($repository->isTemplate($sourceId));
Assert::same(ProductStatus::Draft, $repository->findStatus($sourceId));

$connection->rollBack();
echo "OK\n";
?>
--EXPECT--
OK
