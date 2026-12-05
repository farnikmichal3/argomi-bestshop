--TEST--
Composition adapter maps public Catalog customer-option configuration to the public Tax assessment contract
--FILE--
<?php

use App\Bootstrap\Tax\CatalogTaxableSupplyGroupAssessmentFactory;
use App\Modules\Catalog\Api\CustomerOptionTaxSupplyRole as CatalogRole;
use App\Modules\Catalog\Api\Dto\ProductCustomerOptionConfigurationData;
use App\Modules\Catalog\Api\Dto\ProductCustomerOptionData;
use App\Modules\Catalog\Api\Dto\ProductCustomerOptionValueData;
use App\Modules\Catalog\Api\ProductCustomerOptionReader;
use App\Modules\Tax\Api\CustomerOptionSupplyRole as TaxRole;
use App\Modules\Tax\Api\Dto\TaxableSupplyGroupAssessment;
use App\Modules\Tax\Api\Dto\TaxableSupplyGroupInput;
use App\Modules\Tax\Api\TaxableSupplyGroupAssessor;
use Tester\Assert;

require __DIR__ . '/../../../vendor/autoload.php';

$captured = null;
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

$assessor = new class($captured) implements TaxableSupplyGroupAssessor {
    public ?TaxableSupplyGroupInput $input = null;

    public function __construct(?TaxableSupplyGroupInput &$captured) {}

    public function assess(TaxableSupplyGroupInput $input): TaxableSupplyGroupAssessment
    {
        $this->input = $input;

        return new TaxableSupplyGroupAssessment([104], [103]);
    }
};

$factory = new CatalogTaxableSupplyGroupAssessmentFactory($reader, $assessor);
$result = $factory->assessProductOptions(42, 10);

Assert::same([101, 102, 103, 104], array_map(
    static fn ($component): int => $component->optionValueId,
    $assessor->input?->components ?? [],
));
Assert::same(10, $assessor->input?->mainTaxClassId);
Assert::same(TaxRole::AncillaryToMain, $assessor->input?->components[0]->role);
Assert::same(TaxRole::IndependentSupply, $assessor->input?->components[1]->role);
Assert::same(TaxRole::CompositeComponent, $assessor->input?->components[2]->role);
Assert::same(TaxRole::Unclassified, $assessor->input?->components[3]->role);
Assert::same([104], $result->unclassifiedOptionValueIds);
Assert::same([103], $result->compositeOptionValueIds);

echo "OK\n";
?>
--EXPECT--
OK
