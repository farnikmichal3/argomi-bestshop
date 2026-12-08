--TEST--
Inventory records physical receipts, returns and adjustments with verified authors and append-only history
--FILE--
<?php

use App\Modules\Inventory\Api\InvalidStockMovementException;
use App\Modules\Inventory\Api\InventoryFacade;
use App\Shared\Domain\Quantity\Quantity;
use Nette\Database\DriverException;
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
    $admin = $integration->database->table('admin_user')->insert([
        'email' => 'inventory-f6-22-test@example.invalid',
        'password_hash' => password_hash('integration-test-only', PASSWORD_DEFAULT),
        'status' => 'active',
    ]);
    $adminId = (int) $admin->getPrimary();
    Assert::true($adminId > 0);

    $disabledAdmin = $integration->database->table('admin_user')->insert([
        'email' => 'inventory-f6-22-disabled@example.invalid',
        'password_hash' => password_hash('integration-test-only', PASSWORD_DEFAULT),
        'status' => 'disabled',
    ]);
    $disabledAdminId = (int) $disabledAdmin->getPrimary();

    $stock = $integration->database->table('stock_item')->where('product_variant_id', 1)->fetch();
    Assert::notNull($stock);
    $before = Quantity::fromDecimal((string) $stock->quantity_on_hand);
    $reserved = Quantity::fromDecimal((string) $stock->quantity_reserved);

    $facade->receiveStock(1, Quantity::fromDecimal('2.125'), $adminId, 'Příjem zboží');
    $facade->returnStock(1, Quantity::fromDecimal('0.500'), $adminId, 'Vratka');
    $facade->adjustStock(1, Quantity::fromDecimal('-0.125'), $adminId, 'Inventurní korekce');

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
    foreach ($movements as $movement) {
        Assert::same('admin', $movement->actor_type);
        Assert::same($adminId, (int) $movement->admin_user_id);
    }

    Assert::exception(
        static fn () => $facade->receiveStock(1, Quantity::fromDecimal('1.000'), $disabledAdminId),
        InvalidStockMovementException::class,
    );
    Assert::exception(
        static fn () => $facade->receiveStock(1, Quantity::fromDecimal('-1.000'), $adminId),
        InvalidStockMovementException::class,
    );
    Assert::exception(
        static fn () => $facade->adjustStock(1, Quantity::fromDecimal('0.000'), $adminId),
        InvalidStockMovementException::class,
    );

    $current = Quantity::fromDecimal((string) $after->quantity_on_hand);
    $tooMuch = $reserved->subtract($current)->subtract(Quantity::fromDecimal('0.001'));
    Assert::exception(
        static fn () => $facade->adjustStock(1, $tooMuch, $adminId),
        InvalidStockMovementException::class,
    );

    Assert::exception(
        static fn () => $integration->database->table('stock_movement')->insert([
            'product_variant_id' => 1,
            'delta' => '-1.000',
            'reason' => 'sale',
            'actor_type' => 'admin',
            'admin_user_id' => $adminId,
            'reference_type' => null,
            'reference_id' => null,
        ]),
        DriverException::class,
    );

    $movement = $movements[0];
    Assert::exception(
        static fn () => $integration->database->table('stock_movement')
            ->where('id', $movement->id)
            ->update(['note' => 'pokus o změnu historie']),
        DriverException::class,
    );
    Assert::exception(
        static fn () => $integration->database->table('stock_movement')
            ->where('id', $movement->id)
            ->delete(),
        DriverException::class,
    );
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
