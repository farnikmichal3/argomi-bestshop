--TEST--
Catalog demo product 4 is a localized simple book with one default variant, fixed prices and stock
--FILE--
<?php

use App\Modules\Catalog\Application\ProductDetailService;
use App\Modules\Inventory\Application\ProductAvailabilityService;
use App\Modules\Market\Api\MarketFacade;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Locale\Locale;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$marketContext = $integration->container->getByType(MarketFacade::class)->resolveContext('CZ', new Currency('CZK', 2));

/** @var ProductDetailService $details */
$details = $integration->container->getByType(ProductDetailService::class);
/** @var ProductAvailabilityService $availability */
$availability = $integration->container->getByType(ProductAvailabilityService::class);

$productRow = $integration->database->table('product')
    ->where('code', 'book-online-retail')
    ->fetch();

Assert::notNull($productRow, 'Demo product 4 must be present in the seeded catalog.');
$productId = (int) $productRow->id;

$czech = $details->getById($productId, Locale::fromString('cs'));

Assert::notNull($czech);
Assert::same($productId, $czech->product->id);
Assert::same('Základy online obchodu', $czech->translation?->name);
Assert::count(1, $czech->variants);
Assert::same('BOOK-ECOM-PB', $czech->variants[0]->sku);
Assert::true($czech->variants[0]->isDefault);
Assert::same(420, $czech->variants[0]->weightG);
Assert::same([], $czech->variants[0]->attributeValues);

$english = $details->getById($productId, Locale::fromString('en'));

Assert::notNull($english);
Assert::same('Foundations of Online Retail', $english->translation?->name);

$prices = $integration->database->table('variant_price')
    ->where('product_variant_id', $czech->variants[0]->id)
    ->where('sales_market_id', $marketContext->marketId)
    ->fetchPairs('currency', 'amount_minor');
Assert::same(29900, (int) $prices['CZK']);
Assert::same(1199, (int) $prices['EUR']);

$stock = $availability->getByProductId($productId);
Assert::count(1, $stock->variants);
Assert::same('25.000', $stock->variants[0]->quantityOnHand?->toDecimalString());
Assert::same('0.000', $stock->variants[0]->quantityReserved?->toDecimalString());
Assert::same('25.000', $stock->variants[0]->quantityAvailable?->toDecimalString());

echo "OK\n";
?>
--EXPECT--
OK
