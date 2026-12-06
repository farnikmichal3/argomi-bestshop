--TEST--
Configured product price orchestration blocks unclassified and composite selections before Pricing
--FILE--
<?php

use App\Bootstrap\Tax\CatalogTaxableSupplyGroupAssessmentFactory;
use App\Bootstrap\Tax\ConfiguredProductPriceAssessmentService;
use App\Bootstrap\Tax\TaxableSupplyGroupNotReadyException;
use App\Modules\Catalog\Api\CustomerOptionTaxSupplyRole as CatalogRole;
use App\Modules\Catalog\Api\Dto\ProductCustomerOptionConfigurationData;
use App\Modules\Catalog\Api\Dto\ProductCustomerOptionData;
use App\Modules\Catalog\Api\Dto\ProductCustomerOptionValueData;
use App\Modules\Catalog\Api\ProductCustomerOptionReader;
use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\ConfiguredUnitPriceCalculator;
use App\Modules\Pricing\Api\Dto\ConfiguredUnitPrice;
use App\Modules\Tax\Application\TaxableSupplyGroupAssessmentService;
use App\Modules\Tax\Domain\TaxableSupplyGroupValidator;
use App\Shared\Domain\Money\Currency;
use RuntimeException;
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

$calculator = new class implements ConfiguredUnitPriceCalculator {
    public int $calls = 0;

    public function calculate(
        int $productVariantId,
        array $productOptionValueIds,
        MarketContext $marketContext,
    ): ConfiguredUnitPrice {
        $this->calls++;
        throw new RuntimeException('pricing-called');
    }
};

$factory = new CatalogTaxableSupplyGroupAssessmentFactory(
    $reader,
    new TaxableSupplyGroupAssessmentService(new TaxableSupplyGroupValidator()),
);
$service = new ConfiguredProductPriceAssessmentService($factory, $calculator);
$marketContext = new MarketContext(1, 'CZ', 'CZ', 'cs', new Currency('CZK', 2));

// Úplně klasifikovaná vybraná konfigurace smí pokračovat do Pricing.
Assert::exception(
    static fn() => $service->calculate(42, 10, 7, [101, 102], $marketContext),
    RuntimeException::class,
    'pricing-called',
);
Assert::same(1, $calculator->calls);

// Složená komponenta vyžaduje ruční posouzení a nesmí pokračovat do Pricing.
$compositeException = Assert::exception(
    static fn() => $service->calculate(42, 10, 7, [103], $marketContext),
    TaxableSupplyGroupNotReadyException::class,
);
Assert::same([103], $compositeException->assessment->compositeOptionValueIds);
Assert::same(1, $calculator->calls);

// Nezařazená vybraná hodnota automatický tok zablokuje.
$unclassifiedException = Assert::exception(
    static fn() => $service->calculate(42, 10, 7, [104], $marketContext),
    TaxableSupplyGroupNotReadyException::class,
);
Assert::same([104], $unclassifiedException->assessment->unclassifiedOptionValueIds);
Assert::same(1, $calculator->calls);

echo "OK\n";
?>
--EXPECT--
OK
