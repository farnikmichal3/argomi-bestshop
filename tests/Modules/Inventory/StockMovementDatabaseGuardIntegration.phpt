--TEST--
Database rejects stock movements without the required actor and order provenance
--FILE--
<?php

use Nette\Database\DriverException;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$connection = $integration->database->getConnection();
$connection->beginTransaction();

try {
    Assert::exception(
        static fn () => $integration->database->table('stock_movement')->insert([
            'product_variant_id' => 1,
            'delta' => '1.000',
            'reason' => 'receipt',
            'actor_type' => 'legacy',
            'admin_user_id' => null,
        ]),
        DriverException::class,
    );

    Assert::exception(
        static fn () => $integration->database->table('stock_movement')->insert([
            'product_variant_id' => 1,
            'delta' => '-1.000',
            'reason' => 'sale',
            'actor_type' => 'admin',
            'admin_user_id' => null,
            'reference_type' => null,
            'reference_id' => null,
        ]),
        DriverException::class,
    );
} finally {
    $connection->rollBack();
}

echo "OK\n";
?>
--EXPECT--
OK
