--TEST--
Inventory permissions separate read-only stock access from stock management
--FILE--
<?php

use App\Modules\Inventory\Application\InventoryPermissionResolver;
use Tester\Assert;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$resolver = new InventoryPermissionResolver();

Assert::false($resolver->canView(false, ['inventory_viewer']));
Assert::false($resolver->canManage(false, ['inventory_manager']));
Assert::true($resolver->canView(true, ['inventory_viewer']));
Assert::false($resolver->canManage(true, ['inventory_viewer']));
Assert::true($resolver->canView(true, ['inventory_manager']));
Assert::true($resolver->canManage(true, ['inventory_manager']));
Assert::true($resolver->canView(true, ['admin']));
Assert::true($resolver->canManage(true, ['admin']));
Assert::false($resolver->canView(true, ['catalog_manager']));
Assert::false($resolver->canManage(true, ['shipping_manager']));
Assert::false($resolver->canView(true, []));
Assert::false($resolver->canManage(true, []));

echo "OK\n";
?>
--EXPECT--
OK
