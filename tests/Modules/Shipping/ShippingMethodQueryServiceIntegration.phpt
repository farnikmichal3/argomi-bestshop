--TEST--
ShippingFacade exposes only active shipping methods through its public reader
--FILE--
<?php

use App\Modules\Shipping\Api\ShippingFacade;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$shipping = $integration->container->getByType(ShippingFacade::class);
$database = $integration->database;
$connection = $database->getConnection();

$connection->beginTransaction();

try {
    $suffix = bin2hex(random_bytes(4));
    $active = $database->table('shipping_method')->insert([
        'code' => 'admin-active-' . $suffix,
        'tax_class_id' => 1,
        'is_active' => 1,
        'sort_order' => 999,
    ]);
    $inactive = $database->table('shipping_method')->insert([
        'code' => 'admin-inactive-' . $suffix,
        'tax_class_id' => 1,
        'is_active' => 0,
        'sort_order' => 1000,
    ]);
    $database->table('shipping_method_translation')->insert([
        'shipping_method_id' => $active->getPrimary(),
        'locale' => 'cs',
        'name' => 'Testovací doprava',
    ]);

    $methods = $shipping->findActiveMethods('cs');
    $ids = array_map(static fn ($method): int => $method->id, $methods);
    Assert::true(in_array((int) $active->getPrimary(), $ids, true));
    Assert::false(in_array((int) $inactive->getPrimary(), $ids, true));

    $found = null;
    foreach ($methods as $method) {
        if ($method->id === (int) $active->getPrimary()) {
            $found = $method;
            break;
        }
    }

    Assert::notNull($found);
    Assert::same('admin-active-' . $suffix, $found->code);
    Assert::same('Testovací doprava', $found->name);
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
