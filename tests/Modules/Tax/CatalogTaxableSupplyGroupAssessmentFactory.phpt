--TEST--
Composition adapter assesses only selected Catalog customer-option values
--FILE--
<?php

use App\\Bootstrap\\Tax\\CatalogTaxableSupplyGroupAssessmentFactory;
use App\\Modules\\Catalog\\Api\\CustomerOptionTaxSupplyRole as CatalogRole;
use App\\Modules\\Catalog\\Api\\Dto\\ProductCustomerOptionConfigurationData;
use App\\Modules\\Catalog\\Api\\Dto\\ProductCustomerOptionData;
use App\\Modules\\Catalog\\Api\\Dto\\ProductCustomerOptionValueData;
use App\\Modules\\Catalog\\Api\\ProductCustomerOptionReader;
use App\\Modules\\Tax\\Application\\TaxableSupplyGroupAssessmentService;
use App\\Modules\\Tax\\Domain\\TaxableSupplyGroupValidator;
use InvalidArgumentException;
use Tester\\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$reader = new class implements ProductCustomerOptionReader {
    public function findForProduct(int $productId): ?ProductCustomerOptionConfigurationData
    {
        Assert::same(42, $productId);

        return new ProductCustomerOptionConfigurationData([
            new ProductCustomerOptionData(
                5,
                'SIZE',
                'SELECT',
                true,
                10,
                [],
                [
                    new ProductCustomerOptionValueData(101, 'LARGE', 1, 20, CatalogRole::AncillaryToMain, []),
                    new ProductCustomerOptionValueData(102, 'GIFT_WRAP', 2, 30, CatalogRole::IndependentSupply, []),
                    new ProductCustomerOptionValueData(103, 'BUNDLE', 3, 40, CatalogRole::CompositeComponent, []),
                    new ProductCustomerOptionValueData(104, 'UNKNOWN', 4, 50, CatalogRole::Unclassified, []),
                ],
            ),
        ]);
    }
};

$assessor = new TaxableSupplyGroupAssessmentService(new TaxableSupplyGroupValidator());
$factory = new CatalogTaxableSupplyGroupAssessmentFactory($reader, $assessor);

// Nevybrané COMPOSITE_COMPONENT a UNCLASSIFIED hodnoty nesmí blokovat
// konfiguraci, ve které zákazník vybral pouze ANCILLARY/INDEPENDENT volby.
$validResult = $factory->assessSelectedProductOptions(42, 10, [101, 102]);
Assert::same([], $validResult->unclassifiedOptionValueIds);
Assert::same([], $validResult->compositeOptionValueIds);
Assert::true($validResult->hasCompleteRelationshipClassification());
Assert::false($validResult->requiresManualReview());

// Klasifikace se vyhodnocuje pouze pro skutečně vybrané hodnoty.
$compositeResult = $factory->assessSelectedProductOptions(42, 10, [103]);
Assert::same([], $compositeResult->unclassifiedOptionValueIds);
Assert::same([103], $compositeResult->compositeOptionValueIds);
Assert::true($compositeResult->requiresManualReview());

$unclassifiedResult = $factory->assessSelectedProductOptions(42, 10, [104]);
Assert::same([104], $unclassifiedResult->unclassifiedOptionValueIds);
Assert::same([], $unclassifiedResult->compositeOptionValueIds);
Assert::false($unclassifiedResult->hasCompleteRelationshipClassification());

// Neznámá, duplicitní nebo chybně předaná ID se odmítnou.
Assert::exception(
    static fn() => $factory->assessSelectedProductOptions(42, 10, [999]),
    InvalidArgumentException::class,
);
Assert::exception(
    static fn() => $factory->assessSelectedProductOptions(42, 10, [101, 101]),
    InvalidArgumentException::class,
);
Assert::exception(
    static fn() => $factory->assessSelectedProductOptions(42, 10, [5 => 101]),
    InvalidArgumentException::class,
);

// Produkt bez voleb přijme pouze prázdný seznam vybraných hodnot.
$emptyReader = new class implements ProductCustomerOptionReader {
    public function findForProduct(int $productId): ?ProductCustomerOptionConfigurationData
    {
        Assert::same(43, $productId);

        return null;
    }
};

$emptyFactory = new CatalogTaxableSupplyGroupAssessmentFactory($emptyReader, $assessor);
$emptyResult = $emptyFactory->assessSelectedProductOptions(43, 10, []);
Assert::true($emptyResult->hasCompleteRelationshipClassification());

Assert::exception(
    static fn() => $emptyFactory->assessSelectedProductOptions(43, 10, [101]),
    InvalidArgumentException::class,
);

echo "OK\\n";
?>
--EXPECT--
OK
