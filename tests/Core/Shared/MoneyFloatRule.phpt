--TEST--
PHPStan money float rule distinguishes monetary names and native float type declarations
--FILE--
<?php

use App\Tools\PHPStan\Rules\MoneyFloatRule;
use PhpParser\Node\Identifier;
use PhpParser\Node\NullableType;
use PhpParser\Node\UnionType;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

Assert::true(MoneyFloatRule::isMonetaryName('price'));
Assert::true(MoneyFloatRule::isMonetaryName('unitPrice'));
Assert::true(MoneyFloatRule::isMonetaryName('taxAmount'));
Assert::true(MoneyFloatRule::isMonetaryName('shippingCost'));
Assert::true(MoneyFloatRule::isMonetaryName('nominalTotal'));
Assert::false(MoneyFloatRule::isMonetaryName('weight'));
Assert::false(MoneyFloatRule::isMonetaryName('taxRate'));
Assert::false(MoneyFloatRule::isMonetaryName('priceFactor'));
Assert::false(MoneyFloatRule::isMonetaryName('taxIncluded'));

Assert::true(MoneyFloatRule::isForbiddenMoneyFloat('price', new Identifier('float')));
Assert::true(MoneyFloatRule::isForbiddenMoneyFloat('taxAmount', new Identifier('float')));
Assert::false(MoneyFloatRule::isForbiddenMoneyFloat('weight', new Identifier('float')));
Assert::false(MoneyFloatRule::isForbiddenMoneyFloat('taxRate', new Identifier('float')));
Assert::false(MoneyFloatRule::isForbiddenMoneyFloat('price', new Identifier('int')));

Assert::true(MoneyFloatRule::hasFloatType(new Identifier('float')));
Assert::false(MoneyFloatRule::hasFloatType(new Identifier('int')));
Assert::true(MoneyFloatRule::hasFloatType(new NullableType(new Identifier('float'))));
Assert::true(MoneyFloatRule::hasFloatType(new UnionType([
    new Identifier('int'),
    new Identifier('float'),
])));
Assert::false(MoneyFloatRule::hasFloatType(null));

echo "OK\n";
?>
--EXPECT--
OK
