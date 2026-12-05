--TEST--
Taxable supply group validation fails closed for unclassified values and requires manual review for composite components
--FILE--
<?php

use App\Modules\Tax\Domain\TaxableSupplyComponent;
use App\Modules\Tax\Domain\TaxableSupplyGroup;
use App\Modules\Tax\Domain\TaxableSupplyGroupValidator;
use App\Modules\Tax\Domain\TaxableSupplyRole;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$validator = new TaxableSupplyGroupValidator();

$unclassified = $validator->assess(new TaxableSupplyGroup(10, [
    new TaxableSupplyComponent(101, 20, TaxableSupplyRole::Unclassified),
]));
Assert::false($unclassified->hasCompleteRelationshipClassification());
Assert::false($unclassified->requiresManualReview());
Assert::same([101], $unclassified->unclassifiedOptionValueIds);

$composite = $validator->assess(new TaxableSupplyGroup(10, [
    new TaxableSupplyComponent(102, 20, TaxableSupplyRole::CompositeComponent),
]));
Assert::false($composite->hasCompleteRelationshipClassification());
Assert::true($composite->requiresManualReview());
Assert::same([102], $composite->compositeOptionValueIds);

$classified = $validator->assess(new TaxableSupplyGroup(10, [
    new TaxableSupplyComponent(103, 20, TaxableSupplyRole::AncillaryToMain),
    new TaxableSupplyComponent(104, 30, TaxableSupplyRole::IndependentSupply),
]));
Assert::true($classified->hasCompleteRelationshipClassification());
Assert::false($classified->requiresManualReview());

Assert::exception(
    static fn () => new TaxableSupplyGroup(10, [
        new TaxableSupplyComponent(105, 20, TaxableSupplyRole::AncillaryToMain),
        new TaxableSupplyComponent(105, 30, TaxableSupplyRole::IndependentSupply),
    ]),
    InvalidArgumentException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
