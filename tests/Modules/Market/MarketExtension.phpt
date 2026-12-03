--TEST--
Market module DI extension and public facade are discovered by application Bootstrap
--FILE--
<?php

use App\Core\Module\ModuleRegistry;
use App\Modules\Market\Api\MarketContextReader;
use App\Modules\Market\Api\MarketFacade;
use App\Modules\Market\Infrastructure\DI\MarketExtension;
use Nette\DI\CompilerExtension;
use Nette\DI\Container;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

Assert::contains('Market', ModuleRegistry::MODULES);
Assert::true(class_exists(MarketExtension::class));
Assert::true(is_subclass_of(MarketExtension::class, CompilerExtension::class));
Assert::false((new ReflectionClass(MarketExtension::class))->isAbstract());

$context = IntegrationTestBootstrap::boot($rootDir);
Assert::true($context->container instanceof Container);
Assert::type(MarketFacade::class, $context->container->getByType(MarketFacade::class));
Assert::type(MarketContextReader::class, $context->container->getByType(MarketContextReader::class));

echo "OK\n";
?>
--EXPECT--
OK
