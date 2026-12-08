--TEST--
Inventory emits transactional StockLow and OutOfStock events on real stock-level transitions
--FILE--
<?php

use App\Modules\Inventory\Api\InventoryFacade;
use App\Shared\Domain\Quantity\Quantity;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$facade = $integration->container->getByType(InventoryFacade::class);
$connection = $integration->database->getConnection();
$connection->beginTransaction();

try {
    $stock = $integration->database->table('stock_item')->where('product_variant_id', 1)->fetch();
    Assert::notNull($stock);

    $integration->database->table('stock_item')
        ->where('product_variant_id', 1)
        ->update([
            'track_stock' => 1,
            'allow_backorder' => 0,
            'quantity_on_hand' => '10.000',
            'quantity_reserved' => '0.000',
            'low_stock_threshold' => '0.000',
        ]);

    $facade->setLowStockThreshold(1, Quantity::fromInteger(5));
    Assert::same(0, $integration->database->table('outbox_message')
        ->where('event_name', 'inventory.stock_low')->count('*'));

    $expiresAt = new DateTimeImmutable('+1 hour', new DateTimeZone('UTC'));
    $first = $facade->createReservation(1, Quantity::fromInteger(6), $expiresAt);
    Assert::same(1, $integration->database->table('outbox_message')
        ->where('event_name', 'inventory.stock_low')->count('*'));

    $lowMessage = $integration->database->table('outbox_message')
        ->where('event_name', 'inventory.stock_low')->fetch();
    Assert::notNull($lowMessage);
    $lowPayload = json_decode((string) $lowMessage->payload, true, 512, JSON_THROW_ON_ERROR);
    Assert::same(1, $lowPayload['variantId']);
    Assert::same('4.000', $lowPayload['availableQuantity']);
    Assert::same('5.000', $lowPayload['threshold']);

    $second = $facade->createReservation(1, Quantity::fromInteger(4), $expiresAt);
    Assert::same(1, $integration->database->table('outbox_message')
        ->where('event_name', 'inventory.out_of_stock')->count('*'));

    $outMessage = $integration->database->table('outbox_message')
        ->where('event_name', 'inventory.out_of_stock')->fetch();
    Assert::notNull($outMessage);
    $outPayload = json_decode((string) $outMessage->payload, true, 512, JSON_THROW_ON_ERROR);
    Assert::same(1, $outPayload['variantId']);

    Assert::true($facade->releaseReservation($second->publicId));
    Assert::true($facade->releaseReservation($first->publicId));

    // Stock movements use the same threshold crossing semantics.
    $facade->adjustStock(1, Quantity::fromInteger(-6));
    Assert::same(2, $integration->database->table('outbox_message')
        ->where('event_name', 'inventory.stock_low')->count('*'));
    $facade->adjustStock(1, Quantity::fromInteger(-4));
    Assert::same(2, $integration->database->table('outbox_message')
        ->where('event_name', 'inventory.out_of_stock')->count('*'));

    // A configured backorder remains orderable and must not emit OutOfStock.
    $integration->database->table('stock_item')
        ->where('product_variant_id', 1)
        ->update(['allow_backorder' => 1, 'quantity_on_hand' => '1.000']);
    $facade->adjustStock(1, Quantity::fromInteger(-1));
    Assert::same(2, $integration->database->table('outbox_message')
        ->where('event_name', 'inventory.out_of_stock')->count('*'));
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
