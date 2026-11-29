--TEST--
Catalog demo product 4 loads a localized single-variant book and resolves its default variant
--FILE--
<?php

use App\Modules\Catalog\Application\ProductDetailService;
use App\Modules\Catalog\Application\VariantSelector;
use App\Modules\Catalog\Infrastructure\Persistence\DatabaseVariantSelectionRepository;
use App\Shared\Domain\Locale\Locale;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);

/** @var ProductDetailService $details */
$details = $integration->container->getByType(ProductDetailService::class);
$selector = new VariantSelector(new DatabaseVariantSelectionRepository($integration->database));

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
Assert::count(1, $czech->variants[0]->attributeValues);
Assert::same('binding', $czech->variants[0]->attributeValues[0]->code);
Assert::same('Vazba', $czech->variants[0]->attributeValues[0]->name);
Assert::same('paperback', $czech->variants[0]->attributeValues[0]->value);
Assert::same('Brožovaná', $czech->variants[0]->attributeValues[0]->label);

$english = $details->getById($productId, Locale::fromString('en'));

Assert::notNull($english);
Assert::same('Foundations of Online Retail', $english->translation?->name);
Assert::same('Binding', $english->variants[0]->attributeValues[0]->name);
Assert::same('Paperback', $english->variants[0]->attributeValues[0]->label);

$selectedVariantId = $selector->select($productId, [
    'binding' => ['type' => 'enum', 'value' => 'paperback'],
]);

Assert::same($czech->variants[0]->id, $selectedVariantId);

echo "OK\n";
?>
--EXPECT--
OK
