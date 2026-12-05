--TEST--
Composition adapter maps public Catalog customer-option configuration through the real Tax assessment service
--FILE--
<?php

use App\Bootstrap\Tax\CatalogTaxableSupplyGroupAssessmentFactory;
use App\Modules\Catalog\Api\CustomerOptionTaxSupplyRole as CatalogRole;
use App\Modules\Catalog\Api\Dto\ProductCustomerOptionConfigurationData;
use App\Modules\Catalog\Api\Dto\ProductCustomerOptionData;
use App\Modules\Catalog\Api\Dto\ProductCustomerOptionValueData;
use App\Modules\Catalog\Api\ProductCustomerOptionReader;
use App\Modules\Tax\Application\TaxableSupplyGroupAssessmentService;
use App\Modules\Tax\Domain\TaxableSupplyGroupValidator;
use Tester\Assert;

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
$result = $factory->assessProductOptions(42, 10);

Assert::same([104], $result->unclassifiedOptionValueIds);
Assert::same([103], $result->compositeOptionValueIds);
Assert::false($result->hasCompleteRelationshipClassification());
Assert::true($result->requiresManualReview());

// Produkt bez zákaznických voleb vrací z Catalog API null; pro daňové
// posouzení je to prázdný seznam komponent, nikoli chyba.
$emptyReader = new class implements ProductCustomerOptionReader {
    public function findForProduct(int $productId): ?ProductCustomerOptionConfigurationData
    {
        Assert::same(43, $productId);

        return null;
    }
};

$emptyFactory = new CatalogTaxableSupplyGroupAssessmentFactory($emptyReader, $assessor);
$emptyResult = $emptyFactory->assessProductOptions(43, 10);

Assert::same([], $emptyResult->unclassifiedOptionValueIds);
Assert::same([], $emptyResult->compositeOptionValueIds);
Assert::true($emptyResult->hasCompleteRelationshipClassification());
Assert::false($emptyResult->requiresManualReview());

echo "OK\n";
?>
--EXPECT--
OK
