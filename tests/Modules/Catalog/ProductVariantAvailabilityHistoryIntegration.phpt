--TEST--
Product variant availability history records lifecycle transitions and rejects mutation
--FILE--
<?php

use App\Modules\Catalog\Api\ProductVariantAvailabilityChangeReason;
use App\Modules\Catalog\Api\ProductVariantAvailabilityReader;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$reader = $integration->container->getByType(ProductVariantAvailabilityReader::class);
$connection = $integration->database->getConnection();

$connection->beginTransaction();

try {
    $product = $integration->database->table('product')->where('status', 'active')->fetch();
    Assert::notNull($product);
    $productId = (int) $product->id;

    $variant = $integration->database->table('product_variant')
        ->where('product_id', $productId)
        ->where('is_active', 1)
        ->fetch();
    Assert::notNull($variant);

    $newVariant = $integration->database->table('product_variant')->insert([
        'product_id' => $productId,
        'sku' => 'AVAIL-' . bin2hex(random_bytes(8)),
        'combination_hash' => bin2hex(random_bytes(32)),
        'is_default' => 0,
        'is_active' => 1,
    ]);
    $variantId = (int) $newVariant->getPrimary();

    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $start = $now->modify('-1 day');
    $end = $now->modify('+1 day');
    $created = $reader->findHistoryForPeriod($variantId, $start, $end);
    Assert::count(1, $created);
    Assert::true($created[0]->historyRecordId > 0);
    Assert::same(true, $created[0]->isAvailable);
    Assert::same(ProductVariantAvailabilityChangeReason::VariantCreated, $created[0]->reason);

    // Změna aktivního stavu varianty musí být součástí důkazní historie.
    $integration->database->table('product_variant')->where('id', $variantId)->update(['is_active' => 0]);
    $afterVariantDeactivate = $reader->findHistoryForPeriod($variantId, $start, $end);
    Assert::same(false, $afterVariantDeactivate[array_key_last($afterVariantDeactivate)]->isAvailable);
    Assert::same(ProductVariantAvailabilityChangeReason::VariantDeactivated, $afterVariantDeactivate[array_key_last($afterVariantDeactivate)]->reason);

    $integration->database->table('product_variant')->where('id', $variantId)->update(['is_active' => 1]);
    $afterVariantActivate = $reader->findHistoryForPeriod($variantId, $start, $end);
    Assert::same(true, $afterVariantActivate[array_key_last($afterVariantActivate)]->isAvailable);
    Assert::same(ProductVariantAvailabilityChangeReason::VariantActivated, $afterVariantActivate[array_key_last($afterVariantActivate)]->reason);

    $integration->database->table('product')->where('id', $productId)->update(['status' => 'draft']);
    $afterDeactivate = $reader->findHistoryForPeriod($variantId, $start, $end);
    Assert::same(false, $afterDeactivate[array_key_last($afterDeactivate)]->isAvailable);

    $countAfterDeactivate = $integration->database->table('product_variant_availability_history')
        ->where('product_variant_id', $variantId)
        ->count('*');
    $integration->database->table('product')->where('id', $productId)->update(['status' => 'draft']);
    Assert::same(
        $countAfterDeactivate,
        $integration->database->table('product_variant_availability_history')
            ->where('product_variant_id', $variantId)
            ->count('*'),
    );

    $integration->database->table('product')->where('id', $productId)->update(['status' => 'active']);
    $afterActivate = $reader->findHistoryForPeriod($variantId, $start, $end);
    Assert::same(true, $afterActivate[array_key_last($afterActivate)]->isAvailable);

    $latest = $integration->database->table('product_variant_availability_history')
        ->where('product_variant_id', $variantId)
        ->order('effective_at DESC, id DESC')
        ->limit(1)
        ->fetch();
    Assert::notNull($latest);
    Assert::exception(
        static fn () => $latest->update(['is_available' => 0]),
        Throwable::class,
    );
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
