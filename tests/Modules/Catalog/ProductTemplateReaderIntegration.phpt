--TEST--
Product template reader returns only marked drafts with the requested localized name
--FILE--
<?php

use App\Modules\Catalog\Api\ProductTemplateReader;
use App\Shared\Domain\Locale\Locale;
use Nette\Database\Explorer;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);
require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$connection = $integration->database->getConnection();
$connection->beginTransaction();
/** @var Explorer $database */
$database = $integration->database;
/** @var ProductTemplateReader $reader */
$reader = $integration->container->getByType(ProductTemplateReader::class);

$token = bin2hex(random_bytes(6));
$taxClass = $database->table('tax_class')->order('id ASC')->fetch();
Assert::notNull($taxClass);
$product = $database->table('product')->insert([
    'code' => 'template-reader-' . $token,
    'status' => 'draft',
    'type' => 'physical',
    'tax_class_id' => $taxClass->id,
]);
$productId = (int) $product->id;
$database->table('product_translation')->insert([
    'product_id' => $productId,
    'locale' => 'cs',
    'name' => 'Česká šablona ' . $token,
    'slug' => 'template-reader-cs-' . $token,
]);
$database->table('product_translation')->insert([
    'product_id' => $productId,
    'locale' => 'en',
    'name' => 'English template ' . $token,
    'slug' => 'template-reader-en-' . $token,
]);
$database->table('product_template')->insert(['product_id' => $productId]);

Assert::true($reader->isTemplate($productId));
Assert::false($reader->isTemplate(0));

$cs = array_values(array_filter(
    $reader->findTemplates(Locale::fromString('cs')),
    static fn ($item): bool => $item->id === $productId,
));
Assert::count(1, $cs);
Assert::same('Česká šablona ' . $token, $cs[0]->name);
Assert::same('template-reader-' . $token, $cs[0]->code);

$en = array_values(array_filter(
    $reader->findTemplates(Locale::fromString('en')),
    static fn ($item): bool => $item->id === $productId,
));
Assert::count(1, $en);
Assert::same('English template ' . $token, $en[0]->name);

$connection->rollBack();
echo "OK\n";
?>
--EXPECT--
OK
