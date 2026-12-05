<?php

declare(strict_types=1);

use App\Modules\Catalog\Api\CatalogPermission;
use App\Modules\Catalog\Api\CustomerOptionTaxSupplyRole;
use App\Modules\Catalog\Api\Dto\ProductCustomerOptionConfigurationData;
use App\Modules\Catalog\Api\Dto\ProductCustomerOptionData;
use App\Modules\Catalog\Api\Dto\ProductCustomerOptionValueData;
use App\Modules\Catalog\Api\Dto\ProductEditorData;
use App\Modules\Catalog\Api\Dto\ProductImageData;
use App\Modules\Catalog\Api\ProductCustomerOptionReader;
use App\Modules\Catalog\Api\ProductCustomerOptionWriter;
use App\Modules\Catalog\Api\ProductEditorReader;
use App\Modules\Catalog\Api\ProductImageReader;
use App\Modules\Catalog\Api\ProductImageWriter;
use App\Modules\Catalog\Api\ProductRelationReader;
use App\Modules\Catalog\Api\ProductRelationWriter;
use App\Modules\Catalog\Api\ProductEditorConfigurationReader;
use App\Modules\Catalog\Api\ProductConfigurationWriter;
use App\Modules\Catalog\Api\ProductWriter;
use App\Modules\Catalog\Api\ProductLifecycleWriter;
use App\Modules\Catalog\Api\ProductTemplateReader;
use App\Modules\Catalog\Api\CategoryTreeReader;
use App\Modules\Tax\Api\TaxClassOptionReader;
use App\Modules\Translation\Api\TranslatorFactory;
use App\Modules\Translation\Api\TranslationPermission;
use App\Modules\Media\Api\MediaPermission;
use App\Shared\Domain\Locale\LocaleProvider;
use App\UI\Admin\Products\ProductAdminDataGridFactory;
use App\UI\Admin\Products\ProductsPresenter;
use Nette\Application\UI\Form;
use Nette\Application\UI\TemplateFactory;
use Nette\Http\IRequest;
use Nette\Http\IResponse;
use Nette\Http\Session;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);
require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);

/** @var CatalogPermission $permission */
$permission = new class implements CatalogPermission {
    public function canView(): bool
    {
        return true;
    }

    public function canManage(): bool
    {
        return true;
    }
};

/** @var LocaleProvider $localeProvider */
$localeProvider = $integration->container->getByType(LocaleProvider::class);
/** @var TranslatorFactory $translatorFactory */
$translatorFactory = $integration->container->getByType(TranslatorFactory::class);

$presenter = new ProductsPresenter(
    $integration->container->getByType(ProductAdminDataGridFactory::class),
    $permission,
    $localeProvider,
    $integration->container->getByType(ProductEditorReader::class),
    $integration->container->getByType(ProductImageReader::class),
    $integration->container->getByType(ProductImageWriter::class),
    $integration->container->getByType(ProductRelationReader::class),
    $integration->container->getByType(ProductRelationWriter::class),
    $integration->container->getByType(TaxClassOptionReader::class),
    $integration->container->getByType(ProductWriter::class),
    $integration->container->getByType(ProductLifecycleWriter::class),
    $integration->container->getByType(ProductTemplateReader::class),
    $integration->container->getByType(ProductEditorConfigurationReader::class),
    $integration->container->getByType(ProductConfigurationWriter::class),
    $integration->container->getByType(ProductCustomerOptionReader::class),
    $integration->container->getByType(ProductCustomerOptionWriter::class),
    $integration->container->getByType(CategoryTreeReader::class),
    $translatorFactory,
);

/** @var IRequest $httpRequest */
$httpRequest = $integration->container->getByType(IRequest::class);
/** @var IResponse $httpResponse */
$httpResponse = $integration->container->getByType(IResponse::class);
/** @var Session $session */
$session = $integration->container->getByType(Session::class);
/** @var TemplateFactory $templateFactory */
$templateFactory = $integration->container->getByType(TemplateFactory::class);
/** @var TranslationPermission $translationPermission */
$translationPermission = $integration->container->getByType(TranslationPermission::class);
/** @var MediaPermission $mediaPermission */
$mediaPermission = $integration->container->getByType(MediaPermission::class);

$presenter->injectPrimary($httpRequest, $httpResponse, session: $session, templateFactory: $templateFactory);
$presenter->injectTranslation($translatorFactory, $localeProvider);
$presenter->injectAdminAccess($translatorFactory, $localeProvider, $permission, $translationPermission, $mediaPermission);
$session->getSection('admin')->locale = 'en';

$editData = new ProductEditorData(1, 'locale-tabs-test', 'draft', 'physical', 1, [], []);
(new ReflectionProperty(ProductsPresenter::class, 'editData'))->setValue($presenter, $editData);
(new ReflectionProperty(ProductsPresenter::class, 'customerOptionData'))->setValue(
    $presenter,
    new ProductCustomerOptionConfigurationData([
        new ProductCustomerOptionData(
            10,
            'print_placement',
            'choice',
            true,
            0,
            ['cs' => 'Umístění potisku', 'en' => 'Print placement'],
            [
                new ProductCustomerOptionValueData(
                    11,
                    'single_sided',
                    0,
                    1,
                    CustomerOptionTaxSupplyRole::Unclassified,
                    ['cs' => 'Jednostranný', 'en' => 'Single-sided'],
                ),
            ],
        ),
    ]),
);
(new ReflectionProperty(ProductsPresenter::class, 'taxClassOptions'))->setValue($presenter, [1 => 'Standard (standard)']);

/** @var Form $form */
$form = $presenter->getComponent('productCustomerOptionsForm');
Assert::type(Form::class, $form);
Assert::notNull($form['options']['option_10']['values']['value_11']['taxSupplyRole']);
Assert::same(CustomerOptionTaxSupplyRole::Unclassified->value, $form['options']['option_10']['values']['value_11']['taxSupplyRole']->getValue());
Assert::notNull($form['options']['option_10']['values']['newValue']['taxSupplyRole']);

foreach ($localeProvider->getActiveLocales() as $locale) {
    $code = $locale->getCode();
    Assert::notNull($form['options']['option_10']['translations']->getComponent($code, false));
    Assert::notNull($form['options']['option_10']['values']['value_11']['translations']->getComponent($code, false));
    Assert::notNull($form['options']['option_10']['values']['newValue']['translations']->getComponent($code, false));
    Assert::notNull($form['newOption']['translations']->getComponent($code, false));
    Assert::notNull($form['newOption']['values']['newValue']['translations']->getComponent($code, false));
}

(new ReflectionProperty(ProductsPresenter::class, 'productImages'))->setValue(
    $presenter,
    [
        new ProductImageData(
            20,
            30,
            null,
            'Výchozí ALT text',
            0,
            true,
            'image/jpeg',
            640,
            480,
            12345,
            ['en' => 'English ALT text'],
        ),
    ],
);

/** @var Form $imageForm */
$imageForm = $presenter->getComponent('productImageManagementForm');
Assert::type(Form::class, $imageForm);
$defaultLocaleCode = $localeProvider->getDefault()->getCode();
foreach ($localeProvider->getActiveLocales() as $locale) {
    $code = $locale->getCode();
    Assert::notNull($imageForm->getComponent('altText_' . $code, false));
    $expectedAltText = $code === 'en'
        ? 'English ALT text'
        : ($code === $defaultLocaleCode ? 'Výchozí ALT text' : '');
    Assert::same($expectedAltText, $imageForm['altText_' . $code]->getValue());
}

$imageTemplate = file_get_contents($rootDir . '/app/UI/Admin/Products/product-image-management-form.latte');
Assert::type('string', $imageTemplate);
Assert::contains('data-locale-tabs', $imageTemplate);
Assert::contains('data-locale-panel', $imageTemplate);

$template = file_get_contents($rootDir . '/app/UI/Admin/Products/customer-options-form.latte');
Assert::type('string', $template);
Assert::contains('data-locale-tabs', $template);
Assert::contains('data-locale-panel', $template);

$messageKeys = [
    'products.customer_options.option.title',
    'products.customer_options.values.title',
    'products.customer_options.value.new',
    'products.customer_options.value.tax_supply_role',
    'products.customer_options.value.tax_supply_role_help',
    'products.customer_options.value.tax_supply_role.unclassified',
    'products.customer_options.value.tax_supply_role.ancillary_to_main',
    'products.customer_options.value.tax_supply_role.composite_component',
    'products.customer_options.value.tax_supply_role.independent_supply',
    'products.customer_options.option.new',
];
foreach (['cs', 'en'] as $localeCode) {
    foreach ($messageKeys as $messageKey) {
        $message = $integration->database->table('catalog_message_translation')
            ->where('message_key', $messageKey)
            ->where('locale', $localeCode)
            ->fetch();
        Assert::notNull($message, sprintf('Missing %s translation for %s.', $localeCode, $messageKey));
    }
}

echo "OK\n";
?>
--EXPECT--
OK
