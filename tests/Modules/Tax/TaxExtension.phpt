--TEST--
Tax module DI extension and public facade are discovered by the application Bootstrap
--FILE--
<?php

use App\Core\Module\ModuleRegistry;
use App\Modules\Tax\Api\TaxClassOptionReader;
use App\Modules\Tax\Api\TaxFacade;
use App\Modules\Tax\Api\TaxCalculator;
use App\Modules\Tax\Api\TaxRateReader;
use App\Modules\Tax\Infrastructure\DI\TaxExtension;
use Nette\DI\CompilerExtension;
use Nette\DI\Container;
use Tests\Support\IntegrationTestBootstrap;
use Tester\Assert;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

Assert::contains('Tax', ModuleRegistry::MODULES);
Assert::true(class_exists(TaxExtension::class));
Assert::true(is_subclass_of(TaxExtension::class, CompilerExtension::class));
Assert::false((new ReflectionClass(TaxExtension::class))->isAbstract());

// Skutečná kompilace ověří konvenci TaxExtension a její registraci v Bootstrap.
$context = IntegrationTestBootstrap::boot($rootDir);
Assert::true($context->container instanceof Container);

// Fasáda i úzký read kontrakt jsou dostupné přes automatické vyhledávání služeb.
Assert::type(TaxFacade::class, $context->container->getByType(TaxFacade::class));
Assert::type(TaxClassOptionReader::class, $context->container->getByType(TaxClassOptionReader::class));
Assert::type(TaxRateReader::class, $context->container->getByType(TaxRateReader::class));
Assert::type(TaxCalculator::class, $context->container->getByType(TaxCalculator::class));

echo "OK\n";
?>
--EXPECT--
OK
