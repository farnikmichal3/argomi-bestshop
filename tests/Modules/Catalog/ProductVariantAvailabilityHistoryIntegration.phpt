--TEST--
Product variant availability history records changes and rejects mutation
--FILE--
<?php

use App\Modules\Catalog\Api\ProductVariantAvailabilityChangeReason;
use App\Modules\Catalog\Api\ProductVariantAvailabilityReader;
use App\Modules\Catalog\Infrastructure\Persistence\DatabaseProductVariantAvailabilityRepository;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$repository = $integration->container->getByType(DatabaseProductVariantAvailabilityRepository::class);
$reader = $integration->container->getByType(ProductVariantAvailabilityReader::class);
$connection = $integration->database->getConnection();

$connection->beginTransaction();

try {
    $product = $integration->database->table('product')->where('status', 'active')->fetch();
    Assert::notNull($product);

    $variant = $integration->database->table('product_variant')
        ->where('product_id', (int) $product->id)
        ->where('is_active', 1)
        ->fetch();
    Assert::notNull($variant);
    $variantId = (int) $variant->id;

    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $start = $now->modify('-1 day');
    $end = $now->modify('+1 day');
    $initial = $reader->findHistoryForPeriod($variantId, $start, $end);
    Assert::notSame([], $initial);

    $repository->record(
        $variantId,
        false,
        ProductVariantAvailabilityChangeReason::ProductDeactivated,
    );
    $afterDeactivate = $reader->findHistoryForPeriod($variantId, $start, $end);
    Assert::same(false, $afterDeactivate[array_key_last($afterDeactivate)]->isAvailable);

    $countAfterDeactivate = $integration->database->table('product_variant_availability_history')
        ->where('product_variant_id', $variantId)
        ->count('*');
    $repository->record(
        $variantId,
        false,
        ProductVariantAvailabilityChangeReason::ProductArchived,
    );
    Assert::same(
        $countAfterDeactivate,
        $integration->database->table('product_variant_availability_history')
            ->where('product_variant_id', $variantId)
            ->count('*'),
    );

    $repository->record(
        $variantId,
        true,
        ProductVariantAvailabilityChangeReason::ProductActivated,
    );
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
