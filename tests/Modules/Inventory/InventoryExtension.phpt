--TEST--
Inventory module DI extension and public facade are discovered by application Bootstrap
--FILE--
<?php

use App\Core\Module\ModuleRegistry;
use App\Modules\Inventory\Api\InventoryFacade;
use App\Modules\Inventory\Api\InventoryAdminReader;
use App\Modules\Inventory\Api\ProductAvailabilityReader;
use App\Modules\Inventory\Infrastructure\DI\InventoryExtension;
use Nette\DI\CompilerExtension;
use Nette\DI\Container;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

Assert::contains('Inventory', ModuleRegistry::MODULES);
Assert::true(class_exists(InventoryExtension::class));
Assert::true(is_subclass_of(InventoryExtension::class, CompilerExtension::class));
Assert::false((new ReflectionClass(InventoryExtension::class))->isAbstract());

$context = IntegrationTestBootstrap::boot($rootDir);
Assert::true($context->container instanceof Container);
Assert::type(InventoryFacade::class, $context->container->getByType(InventoryFacade::class));
Assert::type(ProductAvailabilityReader::class, $context->container->getByType(ProductAvailabilityReader::class));
Assert::type(InventoryAdminReader::class, $context->container->getByType(InventoryAdminReader::class));

echo "OK\n";
?>
--EXPECT--
OK
