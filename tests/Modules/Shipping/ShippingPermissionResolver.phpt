--TEST--
Shipping permission resolver keeps shipping roles separate from pricing roles
--FILE--
<?php

use App\Modules\Shipping\Application\ShippingPermissionResolver;
use Tester\Assert;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$resolver = new ShippingPermissionResolver();

Assert::true($resolver->canView(true, ['admin']));
Assert::true($resolver->canManage(true, ['admin']));
Assert::true($resolver->canView(true, ['shipping_manager']));
Assert::true($resolver->canManage(true, ['shipping_manager']));
Assert::false($resolver->canView(true, ['pricing_manager']));
Assert::false($resolver->canManage(true, ['pricing_manager']));
Assert::false($resolver->canView(false, ['shipping_manager']));
Assert::false($resolver->canManage(false, ['shipping_manager']));
Assert::false($resolver->canView(true, []));
Assert::false($resolver->canManage(true, []));

echo "OK\n";
?>
--EXPECT--
OK
