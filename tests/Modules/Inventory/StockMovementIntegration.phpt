--TEST--
Inventory records physical receipts, returns and adjustments atomically with append-only history
--FILE--
<?php

use App\Modules\Inventory\Api\Dto\StockMovementReason;
use App\Modules\Inventory\Api\InvalidStockMovementException;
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
    $before = Quantity::fromDecimal((string) $stock->quantity_on_hand);
    $reserved = Quantity::fromDecimal((string) $stock->quantity_reserved);

    $facade->receiveStock(1, Quantity::fromDecimal('2.125'), 'Příjem zboží');
    $facade->returnStock(1, Quantity::fromDecimal('0.500'), 'Vratka');
    $facade->adjustStock(1, Quantity::fromDecimal('-0.125'), 'Inventurní korekce');

    $after = $integration->database->table('stock_item')->where('product_variant_id', 1)->fetch();
    Assert::same(
        $before->add(Quantity::fromDecimal('2.500'))->toDecimalString(),
        Quantity::fromDecimal((string) $after->quantity_on_hand)->toDecimalString(),
    );

    $movements = $integration->database->table('stock_movement')
        ->where('product_variant_id', 1)
        ->where('reason', ['receipt', 'return', 'adjustment'])
        ->order('id DESC')
        ->limit(3)
        ->fetchAll();
    Assert::same(3, count($movements));
    $movements = array_values($movements);
    Assert::same('adjustment', $movements[0]->reason);
    Assert::same('-0.125', (string) $movements[0]->delta);

    Assert::exception(
        static fn () => $facade->receiveStock(1, Quantity::fromDecimal('-1.000')),
        InvalidStockMovementException::class,
    );
    Assert::exception(
        static fn () => $facade->adjustStock(1, Quantity::fromDecimal('0.000')),
        InvalidStockMovementException::class,
    );

    $current = Quantity::fromDecimal((string) $after->quantity_on_hand);
    $tooMuch = $reserved->subtract($current)->subtract(Quantity::fromDecimal('0.001'));
    Assert::exception(
        static fn () => $facade->adjustStock(1, $tooMuch),
        InvalidStockMovementException::class,
    );

    $movement = $movements[0];
    Assert::exception(
        static fn () => $integration->database->table('stock_movement')
            ->where('id', $movement->id)
            ->update(['note' => 'pokus o změnu historie']),
        Nette\Database\DriverException::class,
    );
    Assert::exception(
        static fn () => $integration->database->table('stock_movement')
            ->where('id', $movement->id)
            ->delete(),
        Nette\Database\DriverException::class,
    );
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
