--TEST--
Tax permissions require authentication and distinguish viewers from managers
--FILE--
<?php

use App\Modules\Tax\Application\TaxPermissionResolver;
use Tester\Assert;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

$resolver = new TaxPermissionResolver();

Assert::false($resolver->canView(false, ['tax_manager']));
Assert::false($resolver->canManage(false, ['tax_manager']));

Assert::true($resolver->canView(true, ['tax_viewer']));
Assert::false($resolver->canManage(true, ['tax_viewer']));

Assert::true($resolver->canView(true, ['tax_manager']));
Assert::true($resolver->canManage(true, ['tax_manager']));

Assert::true($resolver->canView(true, ['admin']));
Assert::true($resolver->canManage(true, ['admin']));

Assert::false($resolver->canView(true, ['customer']));
Assert::false($resolver->canManage(true, ['customer']));

echo "OK\n";
?>
--EXPECT--
OK
