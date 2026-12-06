--TEST--
Shipping module DI extension and public facade are discovered by application Bootstrap
--FILE--
<?php

use App\Core\Module\ModuleRegistry;
use App\Modules\Shipping\Api\ShippingFacade;
use App\Modules\Shipping\Api\ShippingMethodPriceReader;
use App\Modules\Shipping\Infrastructure\DI\ShippingExtension;
use Nette\DI\CompilerExtension;
use Nette\DI\Container;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

Assert::contains('Shipping', ModuleRegistry::MODULES);
Assert::true(class_exists(ShippingExtension::class));
Assert::true(is_subclass_of(ShippingExtension::class, CompilerExtension::class));
Assert::false((new ReflectionClass(ShippingExtension::class))->isAbstract());

$context = IntegrationTestBootstrap::boot($rootDir);
Assert::true($context->container instanceof Container);
Assert::type(ShippingFacade::class, $context->container->getByType(ShippingFacade::class));
Assert::type(ShippingMethodPriceReader::class, $context->container->getByType(ShippingMethodPriceReader::class));

echo "OK\n";
?>
--EXPECT--
OK
