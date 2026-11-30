<?php

declare(strict_types=1);

use App\Modules\Translation\Api\LocaleManager;
use App\Modules\Translation\Api\MessageTranslationReader;
use App\Modules\Translation\Api\MessageTranslationWriter;
use App\Modules\Translation\Api\TranslationDomain;
use App\Modules\Translation\Api\TranslationPermission;
use App\Modules\Catalog\Api\CatalogPermission as AdminCatalogPermission;
use App\Modules\Media\Api\MediaPermission;
use App\Modules\Translation\Api\TranslatorFactory;
use App\Shared\Domain\Locale\LocaleProvider;
use App\UI\Admin\Translations\TranslationsPresenter;
use Nette\Application\ForbiddenRequestException;
use Nette\Application\UI\Form;
use Nette\Application\UI\TemplateFactory;
use Nette\Http\IRequest;
use Nette\Http\IResponse;
use Nette\Http\Session;
use Nette\Database\Explorer;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
/** @var Explorer $database */
$database = $integration->database;
$pdo = $database->getConnection()->getPdo();

/** @var MessageTranslationReader $reader */
$reader = $integration->container->getByType(MessageTranslationReader::class);
/** @var MessageTranslationWriter $writer */
$writer = $integration->container->getByType(MessageTranslationWriter::class);
/** @var LocaleManager $localeManager */
$localeManager = $integration->container->getByType(LocaleManager::class);
/** @var TranslatorFactory $translatorFactory */
$translatorFactory = $integration->container->getByType(TranslatorFactory::class);
/** @var LocaleProvider $localeProvider */
$localeProvider = $integration->container->getByType(LocaleProvider::class);

$getManageForm = static function (TranslationsPresenter $presenter): Form {
    $form = $presenter->getComponent('manageForm');

    if (!$form instanceof Form) {
        throw new RuntimeException('TranslationsPresenter must create its management form.');
    }

    return $form;
};

/** @var IRequest $httpRequest */
$httpRequest = $integration->container->getByType(IRequest::class);
/** @var IResponse $httpResponse */
$httpResponse = $integration->container->getByType(IResponse::class);
/** @var Session $session */
$session = $integration->container->getByType(Session::class);
/** @var TemplateFactory $templateFactory */
$templateFactory = $integration->container->getByType(TemplateFactory::class);
/** @var AdminCatalogPermission $adminCatalogPermission */
$adminCatalogPermission = $integration->container->getByType(AdminCatalogPermission::class);
/** @var MediaPermission $mediaPermission */
$mediaPermission = $integration->container->getByType(MediaPermission::class);

$preparePresenter = static function (
    TranslationsPresenter $presenter,
    TranslationPermission $permission,
) use (
    $httpRequest,
    $httpResponse,
    $session,
    $templateFactory,
    $translatorFactory,
    $localeProvider,
    $adminCatalogPermission,
    $mediaPermission,
): void {
    $presenter->injectPrimary($httpRequest, $httpResponse, session: $session, templateFactory: $templateFactory);
    $presenter->injectTranslation($translatorFactory, $localeProvider);
    $presenter->injectAdminAccess(
        $translatorFactory,
        $localeProvider,
        $adminCatalogPermission,
        $permission,
        $mediaPermission,
    );
};

$coreKey = 'button.add_to_cart';
$locale = 'cs';

$readCore = static function () use ($pdo, $coreKey, $locale): array {
    $statement = $pdo->prepare(
        'SELECT message_text, source, is_customized FROM catalog_message_translation WHERE message_key = ? AND locale = ?',
    );
    $statement->execute([$coreKey, $locale]);

    $row = $statement->fetch(PDO::FETCH_ASSOC);
    if (!is_array($row)) {
        throw new RuntimeException('The seeded core translation must exist.');
    }

    return $row;
};

$original = $readCore();
Assert::same('core', $original['source']);
Assert::same(0, $original['is_customized']);

$viewerPermission = new class implements TranslationPermission {
    public function canView(): bool
    {
        return true;
    }

    public function canManage(): bool
    {
        return false;
    }
};

$viewerPresenter = new TranslationsPresenter(
    $reader,
    $writer,
    $localeManager,
    $translatorFactory,
    $viewerPermission,
    $localeProvider,
);
$preparePresenter($viewerPresenter, $viewerPermission);

$viewerForm = $getManageForm($viewerPresenter);
$viewerSubmit = $viewerForm->onSuccess[0];

foreach (['update', 'delete', 'create'] as $operation) {
    Assert::exception(
        static fn () => $viewerSubmit($viewerForm, (object) [
            'operation' => $operation,
            'domain' => TranslationDomain::Catalog->value,
            'messageKey' => $coreKey,
            'locale' => $locale,
            'messageText' => 'Unauthorized change',
        ]),
        ForbiddenRequestException::class,
    );

    Assert::same($original, $readCore());
}

$managerPermission = new class implements TranslationPermission {
    public function canView(): bool
    {
        return true;
    }

    public function canManage(): bool
    {
        return true;
    }
};

$managerPresenter = new TranslationsPresenter(
    $reader,
    $writer,
    $localeManager,
    $translatorFactory,
    $managerPermission,
    $localeProvider,
);
$preparePresenter($managerPresenter, $managerPermission);

foreach (['update', 'delete'] as $operation) {
    $managerForm = $getManageForm($managerPresenter);
    $managerSubmit = $managerForm->onSuccess[0];

    $managerSubmit($managerForm, (object) [
        'operation' => $operation,
        'domain' => TranslationDomain::Catalog->value,
        'messageKey' => $coreKey,
        'locale' => $locale,
        'messageText' => 'Unauthorized change',
    ]);

    Assert::true($managerForm->hasErrors(), 'Ani správce nesmí upravit ani odstranit systémový zdroj.');
    Assert::same($original, $readCore());
}

$deniedViewPermission = new class implements TranslationPermission {
    public function canView(): bool
    {
        return false;
    }

    public function canManage(): bool
    {
        return false;
    }
};

$deniedViewPresenter = new TranslationsPresenter(
    $reader,
    $writer,
    $localeManager,
    $translatorFactory,
    $deniedViewPermission,
    $localeProvider,
);
$preparePresenter($deniedViewPresenter, $deniedViewPermission);

Assert::exception(
    static fn () => $deniedViewPresenter->renderDefault(),
    ForbiddenRequestException::class,
);

echo "OK\n";
?>
--EXPECT--
OK
