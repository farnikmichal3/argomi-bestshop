--TEST--
Pricing permissions require authentication and separate viewer and manager roles
--FILE--
<?php

use App\Modules\Pricing\Application\PricingPermissionResolver;
use Tester\Assert;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$resolver = new PricingPermissionResolver();

Assert::false($resolver->canView(false, ['pricing_manager']));
Assert::false($resolver->canManage(false, ['pricing_manager']));

Assert::true($resolver->canView(true, ['pricing_viewer']));
Assert::false($resolver->canManage(true, ['pricing_viewer']));

Assert::true($resolver->canView(true, ['pricing_manager']));
Assert::true($resolver->canManage(true, ['pricing_manager']));

Assert::true($resolver->canView(true, ['admin']));
Assert::true($resolver->canManage(true, ['admin']));

Assert::false($resolver->canView(true, ['catalog_manager']));
Assert::false($resolver->canManage(true, ['catalog_manager']));
Assert::false($resolver->canView(true, ['customer']));
Assert::false($resolver->canManage(true, ['customer']));

echo "OK\n";
?>
--EXPECT--
OK
