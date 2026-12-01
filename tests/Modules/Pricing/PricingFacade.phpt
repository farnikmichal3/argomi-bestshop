--TEST--
PricingFacade is the public entry point of the Pricing module
--FILE--
<?php

use App\Modules\Pricing\Api\PricingFacade;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

Assert::true((new ReflectionClass(PricingFacade::class))->isFinal());
Assert::true((new ReflectionClass(PricingFacade::class))->isReadOnly());

$facade = new PricingFacade();

Assert::type(PricingFacade::class, $facade);

echo "OK\n";
?>
--EXPECT--
OK
