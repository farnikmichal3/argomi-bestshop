<?php

declare(strict_types=1);

use App\Modules\Catalog\Api\AttributeAdminReader;
use App\Modules\Catalog\Api\AttributeDataType;
use App\Modules\Catalog\Api\AttributeWriter;
use App\Modules\Catalog\Api\CatalogPermission;
use App\Modules\Catalog\Api\Dto\AttributeEditorData;
use App\Modules\Catalog\Api\Dto\AttributeValueEditorData;
use App\Modules\Translation\Api\TranslatorFactory;
use App\Modules\Translation\Api\UnitFormatter;
use App\Modules\Translation\Api\TranslationPermission;
use App\Modules\Media\Api\MediaPermission;
use App\Shared\Domain\Locale\LocaleProvider;
use App\UI\Admin\Catalog\Attributes\AttributesPresenter;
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

/** @var AttributeAdminReader $attributeReader */
$attributeReader = $integration->container->getByType(AttributeAdminReader::class);
/** @var AttributeWriter $attributeWriter */
$attributeWriter = $integration->container->getByType(AttributeWriter::class);
/** @var LocaleProvider $localeProvider */
$localeProvider = $integration->container->getByType(LocaleProvider::class);
/** @var TranslatorFactory $translatorFactory */
$translatorFactory = $integration->container->getByType(TranslatorFactory::class);
/** @var UnitFormatter $unitFormatter */
$unitFormatter = $integration->container->getByType(UnitFormatter::class);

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

$presenter = new AttributesPresenter(
    $attributeReader,
    $attributeWriter,
    $permission,
    $localeProvider,
    $translatorFactory,
    $unitFormatter,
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

/** @var Form $createForm */
$createForm = $presenter->getComponent('createForm');
Assert::type(Form::class, $createForm);

$attributeProperty = new ReflectionProperty(AttributesPresenter::class, 'attribute');
$attributeProperty->setValue($presenter, new AttributeEditorData(
    1,
    'test-enum',
    AttributeDataType::Enum,
    null,
    false,
    0,
    ['cs' => 'Testovací atribut', 'en' => 'Test attribute'],
    [new AttributeValueEditorData(1, 'test-value', 0, ['cs' => 'Testovací hodnota', 'en' => 'Test value'])],
    false,
));

/** @var Form $editForm */
$editForm = $presenter->getComponent('editForm');
Assert::type(Form::class, $editForm);

/** @var Form $createValueForm */
$createValueForm = $presenter->getComponent('createValueForm');
Assert::type(Form::class, $createValueForm);

$valueProperty = new ReflectionProperty(AttributesPresenter::class, 'attributeValue');
$valueProperty->setValue($presenter, new AttributeValueEditorData(
    1,
    'test-value',
    0,
    ['cs' => 'Testovací hodnota', 'en' => 'Test value'],
));

/** @var Form $editValueForm */
$editValueForm = $presenter->getComponent('editValueForm');
Assert::type(Form::class, $editValueForm);

foreach ($localeProvider->getActiveLocales() as $locale) {
    $code = $locale->getCode();
    Assert::notNull($createForm['translations'][$code]->getComponent('name', false));
    Assert::notNull($editForm['translations'][$code]->getComponent('name', false));
    Assert::notNull($createValueForm['translations'][$code]->getComponent('label', false));
    Assert::notNull($editValueForm['translations'][$code]->getComponent('label', false));
}

echo "OK\n";
?>
--EXPECT--
OK
