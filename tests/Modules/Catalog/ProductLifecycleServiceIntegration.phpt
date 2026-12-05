--TEST--
Product lifecycle archives permanently and creates an independent safe draft copy
--FILE--
<?php

use App\Modules\Catalog\Api\CatalogPermission;
use App\Modules\Catalog\Application\ProductLifecycleRepository;
use App\Modules\Catalog\Application\ProductLifecycleService;
use App\Modules\Catalog\Domain\Product\ProductStatus;
use App\Modules\Market\Api\MarketFacade;
use App\Modules\Media\Api\MediaPermission;
use App\Modules\Media\Application\MediaAssetRepository;
use App\Modules\Media\Application\MediaAssetService;
use App\Modules\Media\Application\MediaFileStorage;
use App\Modules\Media\Application\MediaImageProcessor;
use App\Shared\Application\Transaction\Transaction;
use App\Shared\Domain\Money\Currency;
use Nette\Database\Explorer;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);
require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);

// Celý test běží v transakci: ověří i nevratnou archivaci, ale nezanechá produkty v katalogu.
$connection = $integration->database->getConnection();
$connection->beginTransaction();
/** @var Explorer $database */
$database = $integration->database;
/** @var ProductLifecycleRepository $repository */
$repository = $integration->container->getByType(ProductLifecycleRepository::class);
/** @var Transaction $transaction */
$transaction = $integration->container->getByType(Transaction::class);

$permission = new class implements CatalogPermission {
    public function canView(): bool
    {
        return true;
    }

    public function canManage(): bool
    {
        return true;
    }
};
$service = new ProductLifecycleService($repository, $transaction, $permission);
$mediaStorage = $integration->container->getByType(MediaFileStorage::class);
$mediaAssetService = new MediaAssetService(
    $integration->container->getByType(MediaImageProcessor::class),
    $mediaStorage,
    $integration->container->getByType(MediaAssetRepository::class),
    $transaction,
    new class implements MediaPermission {
        public function canView(): bool
        {
            return true;
        }

        public function canManage(): bool
        {
            return true;
        }
    },
);

$token = bin2hex(random_bytes(6));
$taxClass = $database->table('tax_class')->order('id ASC')->fetch();
Assert::notNull($taxClass);
$source = $database->table('product')->insert([
    'code' => 'f5-25-source-' . $token,
    'status' => 'active',
    'type' => 'physical',
    'tax_class_id' => $taxClass->id,
]);
$sourceId = (int) $source->id;
$database->table('product_translation')->insert([
    'product_id' => $sourceId,
    'locale' => 'cs',
    'name' => 'Testovací produkt ' . $token,
    'slug' => 'f5-25-source-' . $token,
    'short_description' => 'Krátký popis',
    'description' => '<p>Popis</p>',
    'meta_title' => 'SEO title',
    'meta_description' => 'SEO description',
]);
$sourceVariant = $database->table('product_variant')->insert([
    'product_id' => $sourceId,
    'sku' => 'F525-' . strtoupper($token),
    'ean' => '859' . str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT),
    'combination_hash' => hash('sha256', 'f5-25-' . $token),
    'is_default' => 1,
    'is_active' => 1,
    'weight_g' => 250,
    'length_mm' => 300,
    'width_mm' => 200,
    'height_mm' => 20,
    'sort_order' => 3,
]);
$sourceVariantId = (int) $sourceVariant->id;
$currency = $database->table('currency')->order('code ASC')->fetch();
Assert::notNull($currency);
$marketContext = $integration->container->getByType(MarketFacade::class)->resolveContext(
    'CZ',
    new Currency((string) $currency->code, (int) $currency->minor_units),
);
$database->table('variant_price')->insert([
    'product_variant_id' => $sourceVariantId,
    'sales_market_id' => $marketContext->marketId,
    'currency' => $currency->code,
    'amount_minor' => 1299,
    'tax_included' => 1,
]);
$sourceOption = $database->table('product_option')->insert([
    'product_id' => $sourceId,
    'code' => 'gift_wrap',
    'type' => 'choice',
]);
$sourceOptionValue = $database->table('product_option_value')->insert([
    'product_option_id' => $sourceOption->id,
    'code' => 'gift_box',
    'tax_class_id' => $taxClass->id,
    'tax_supply_role' => 'INDEPENDENT_SUPPLY',
]);
$database->table('option_value_price')->insert([
    'product_option_value_id' => $sourceOptionValue->id,
    'sales_market_id' => $marketContext->marketId,
    'currency' => $currency->code,
    'delta_minor' => 250,
    'tax_included' => 1,
]);
$database->table('stock_item')->insert([
    'product_variant_id' => $sourceVariantId,
    'track_stock' => 0,
    'allow_backorder' => 1,
    'quantity_on_hand' => '15.000',
    'quantity_reserved' => '3.000',
]);
$fixtureImage = imagecreatetruecolor(32, 32);
if ($fixtureImage === false) {
    throw new RuntimeException('Nepodařilo se vytvořit testovací obrázek.');
}
imagefill($fixtureImage, 0, 0, imagecolorallocate($fixtureImage, 80, 120, 160));
ob_start();
imagepng($fixtureImage);
$png = ob_get_clean();
imagedestroy($fixtureImage);
if ($png === false || $png === '') {
    throw new RuntimeException('Nepodařilo se vytvořit PNG testovací fixture.');
}
$mediaAssetId = $mediaAssetService->upload($png, 'shirt-' . $token . '.png');
$mediaAsset = $database->table('media_asset')->get($mediaAssetId);
Assert::notNull($mediaAsset);
Assert::same('image/png', $mediaAsset->source_mime_type);
Assert::true((int) $mediaAsset->source_width > 0);
Assert::true((int) $mediaAsset->source_height > 0);
$mediaDerivatives = $database->table('media_asset_derivative')
    ->where('media_asset_id', $mediaAssetId)
    ->fetchAll();
Assert::same(3, count($mediaDerivatives));
$storedMediaKeys = [(string) $mediaAsset->storage_key];
foreach ($mediaDerivatives as $mediaDerivative) {
    $storedMediaKeys[] = (string) $mediaDerivative->storage_key;
}
foreach ($storedMediaKeys as $storageKey) {
    Assert::true($mediaStorage->exists($storageKey));
}
$sourceImage = $database->table('product_image')->insert([
    'product_id' => $sourceId,
    'media_asset_id' => $mediaAsset->id,
    'product_variant_id' => $sourceVariantId,
    'file_path' => $mediaAsset->storage_key,
    'alt_text' => 'Tričko test',
    'sort_order' => 2,
    'is_primary' => 1,
]);
$sourceImageId = (int) $sourceImage->id;
$defaultLanguage = $database->table('language')->where('is_default', 1)->where('is_active', 1)->fetch();
Assert::notNull($defaultLanguage);
$database->table('product_image_alt_translation')->insert([
    'product_image_id' => $sourceImageId,
    'locale' => $defaultLanguage->code,
    'alt_text' => 'Tričko test',
]);
$listingMediaDerivative = $database->table('media_asset_derivative')
    ->where('media_asset_id', $mediaAssetId)
    ->where('variant', 'listing')
    ->fetch();
Assert::notNull($listingMediaDerivative);
$derivativePath = (string) $listingMediaDerivative->storage_key;
$database->table('product_image_derivative')->insert([
    'product_image_id' => $sourceImageId,
    'format' => 'webp',
    'source_sha256' => hash('sha256', 'image-source-' . $token),
    'recipe_sha256' => hash('sha256', 'image-recipe-' . $token),
    'width' => 600,
    'height' => 600,
    'file_path' => $derivativePath,
    'file_size_bytes' => 12345,
]);

$service->archive($sourceId);
Assert::same(ProductStatus::Archived, $repository->findStatus($sourceId));
Assert::same(0, (int) $database->table('product_variant')->get($sourceVariantId)->is_active);

Assert::exception(
    fn () => $service->archive($sourceId),
    InvalidArgumentException::class,
);

$pdo = $database->getConnection()->getPdo();
$terminalStateError = null;
try {
    $pdo->prepare("UPDATE product SET status = 'draft' WHERE id = ?")->execute([$sourceId]);
} catch (PDOException $exception) {
    $terminalStateError = $exception;
}
Assert::type(PDOException::class, $terminalStateError);
Assert::same('45000', (string) $terminalStateError->getCode());
Assert::same('archived', $database->table('product')->get($sourceId)->status);

$copyId = $service->createCopyFromArchived($sourceId);
Assert::true($copyId > 0);
Assert::notSame($sourceId, $copyId);
$copy = $database->table('product')->get($copyId);
Assert::same('draft', $copy->status);
Assert::same('physical', $copy->type);
Assert::same((int) $taxClass->id, (int) $copy->tax_class_id);
Assert::contains('-copy', $copy->code);

$copyTranslation = $database->table('product_translation')
    ->where('product_id', $copyId)
    ->where('locale', 'cs')
    ->fetch();
Assert::notNull($copyTranslation);
Assert::same('Testovací produkt ' . $token, $copyTranslation->name);
Assert::same('<p>Popis</p>', $copyTranslation->description);
Assert::notSame(
    $database->table('product_translation')->where('product_id', $sourceId)->where('locale', 'cs')->fetch()->slug,
    $copyTranslation->slug,
);

$copyVariant = $database->table('product_variant')->where('product_id', $copyId)->fetch();
Assert::notNull($copyVariant);
Assert::notSame($sourceVariantId, (int) $copyVariant->id);
Assert::same(0, (int) $copyVariant->is_active);
Assert::same(1, (int) $copyVariant->is_default);
Assert::null($copyVariant->ean);
Assert::contains('COPY-' . $copyId . '-', $copyVariant->sku);
Assert::same($sourceVariant->combination_hash, $copyVariant->combination_hash);
Assert::same(250, (int) $copyVariant->weight_g);
Assert::same(300, (int) $copyVariant->length_mm);
Assert::same(200, (int) $copyVariant->width_mm);
Assert::same(20, (int) $copyVariant->height_mm);

$copyPrice = $database->table('variant_price')
    ->where('product_variant_id', $copyVariant->id)
    ->where('sales_market_id', $marketContext->marketId)
    ->where('currency', $currency->code)
    ->fetch();
Assert::notNull($copyPrice);
Assert::same(1299, (int) $copyPrice->amount_minor);
Assert::same(1, (int) $copyPrice->tax_included);
Assert::same($marketContext->marketId, (int) $copyPrice->sales_market_id);
$copyOption = $database->table('product_option')->where('product_id', $copyId)->fetch();
Assert::notNull($copyOption);
$copyOptionValue = $database->table('product_option_value')->where('product_option_id', $copyOption->id)->fetch();
Assert::notNull($copyOptionValue);
Assert::same('INDEPENDENT_SUPPLY', $copyOptionValue->tax_supply_role);
$copyOptionPrice = $database->table('option_value_price')->where('product_option_value_id', $copyOptionValue->id)->fetch();
Assert::notNull($copyOptionPrice);
Assert::same($marketContext->marketId, (int) $copyOptionPrice->sales_market_id);
Assert::same($currency->code, $copyOptionPrice->currency);
Assert::same(250, (int) $copyOptionPrice->delta_minor);

$copyStock = $database->table('stock_item')
    ->where('product_variant_id', $copyVariant->id)
    ->fetch();
Assert::notNull($copyStock);
Assert::same(0, (int) $copyStock->track_stock);
Assert::same(1, (int) $copyStock->allow_backorder);
Assert::same('0', (string) $copyStock->quantity_on_hand);
Assert::same('0', (string) $copyStock->quantity_reserved);
Assert::same(0, $database->table('variant_price_history')
    ->where('product_variant_id', $copyVariant->id)->count('*'));
Assert::same(0, $database->table('stock_movement')
    ->where('product_variant_id', $copyVariant->id)->count('*'));

$copyImage = $database->table('product_image')->where('product_id', $copyId)->fetch();
Assert::notNull($copyImage);
Assert::notSame($sourceImageId, (int) $copyImage->id);
Assert::same((int) $mediaAsset->id, (int) $copyImage->media_asset_id);
Assert::same((int) $copyVariant->id, (int) $copyImage->product_variant_id);
$copyAltTranslation = $database->table('product_image_alt_translation')
    ->where('product_image_id', $copyImage->id)
    ->where('locale', $defaultLanguage->code)
    ->fetch();
Assert::notNull($copyAltTranslation);
Assert::same('Tričko test', $copyAltTranslation->alt_text);
$copyDerivative = $database->table('product_image_derivative')
    ->where('product_image_id', $copyImage->id)->fetch();
Assert::notNull($copyDerivative);
Assert::same($derivativePath, $copyDerivative->file_path);

$draft = $database->table('product')->insert([
    'code' => 'f5-25-draft-' . $token,
    'status' => 'draft',
    'type' => 'physical',
    'tax_class_id' => $taxClass->id,
]);
Assert::exception(
    fn () => $service->createCopyFromArchived((int) $draft->id),
    InvalidArgumentException::class,
);

$cleanupMedia = static function () use ($database, $mediaAssetService, $mediaAssetId): void {
    foreach ($database->table('product_image')->where('media_asset_id', $mediaAssetId)->fetchAll() as $image) {
        $imageId = (int) $image->id;
        $database->table('product_image_alt_translation')
            ->where('product_image_id', $imageId)
            ->delete();
        $database->table('product_image_derivative')
            ->where('product_image_id', $imageId)
            ->delete();
        $database->table('product_image')->where('id', $imageId)->delete();
    }

    $mediaAssetService->delete($mediaAssetId);
};

// Záložní úklid proběhne i při selhání některého pozdějšího assertionu.
register_shutdown_function(static function () use ($cleanupMedia): void {
    try {
        $cleanupMedia();
    } catch (\Throwable $exception) {
        error_log('Product lifecycle media fixture cleanup failed: ' . $exception->getMessage());
    }
});

$cleanupMedia();
Assert::null($database->table('media_asset')->get($mediaAssetId));
foreach ($storedMediaKeys as $storageKey) {
    Assert::false($mediaStorage->exists($storageKey));
}

// Testovací produkty, varianty, překlady i události vrátíme zpět.
$connection->rollBack();

echo "OK\n";
?>
--EXPECT--
OK
