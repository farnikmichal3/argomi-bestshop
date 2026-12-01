--TEST--
Pricing module DI extension and public facade are discovered by application Bootstrap
--FILE--
<?php

use App\Core\Module\ModuleRegistry;
use App\Modules\Pricing\Api\PricingFacade;
use App\Modules\Pricing\Infrastructure\DI\PricingExtension;
use Nette\DI\CompilerExtension;
use Nette\DI\Container;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

Assert::contains('Pricing', ModuleRegistry::MODULES);
Assert::true(class_exists(PricingExtension::class));
Assert::true(is_subclass_of(PricingExtension::class, CompilerExtension::class));
Assert::false((new ReflectionClass(PricingExtension::class))->isAbstract());

// Skutečná kompilace ověří konvenci PricingExtension a její registraci v Bootstrap.
$context = IntegrationTestBootstrap::boot($rootDir);
Assert::true($context->container instanceof Container);
Assert::type(PricingFacade::class, $context->container->getByType(PricingFacade::class));

echo "OK\n";
?>
--EXPECT--
OK
