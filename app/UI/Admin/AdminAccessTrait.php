<?php

declare(strict_types=1);

namespace App\UI\Admin;

use App\Modules\Catalog\Api\CatalogPermission;
use App\Modules\Media\Api\MediaPermission;
use App\Modules\Translation\Api\TranslationDomain;
use App\Modules\Translation\Api\TranslationPermission;
use App\Modules\Tax\Api\TaxPermission;
use App\Modules\Shipping\Api\ShippingPermission;
use App\Modules\Inventory\Api\InventoryPermission;
use App\Modules\Translation\Api\TranslatorFactory;
use App\Shared\Domain\Locale\InvalidLocaleException;
use App\Shared\Domain\Locale\Locale;
use App\Shared\Domain\Locale\LocaleProvider;
use Nette\Application\BadRequestException;
use Nette\Application\UI\Form;
use stdClass;

/**
 * Shared authentication boundary and navigation state for protected admin presenters.
 */
trait AdminAccessTrait
{
    private TranslatorFactory $adminTranslatorFactory;
    private LocaleProvider $adminLocaleProvider;
    private CatalogPermission $adminCatalogPermission;
    private MediaPermission $adminMediaPermission;
    private TranslationPermission $adminTranslationPermission;
    private ?TaxPermission $adminTaxPermission = null;
    private ?ShippingPermission $adminShippingPermission = null;
    private ?InventoryPermission $adminInventoryPermission = null;

    public function injectAdminAccess(
        TranslatorFactory $translatorFactory,
        LocaleProvider $localeProvider,
        CatalogPermission $catalogPermission,
        TranslationPermission $translationPermission,
        MediaPermission $mediaPermission,
    ): void {
        $this->adminTranslatorFactory = $translatorFactory;
        $this->adminLocaleProvider = $localeProvider;
        $this->adminCatalogPermission = $catalogPermission;
        $this->adminMediaPermission = $mediaPermission;
        $this->adminTranslationPermission = $translationPermission;
    }

    public function injectShippingPermission(ShippingPermission $shippingPermission): void
    {
        $this->adminShippingPermission = $shippingPermission;
    }

    public function injectInventoryPermission(InventoryPermission $inventoryPermission): void
    {
        $this->adminInventoryPermission = $inventoryPermission;
    }

    public function injectTaxPermission(TaxPermission $taxPermission): void
    {
        $this->adminTaxPermission = $taxPermission;
    }

    protected function startup(): void
    {
        parent::startup();

        if (!$this->getUser()->isLoggedIn()) {
            $this->redirect(':Admin:Identity:Login:default');
        }
    }

    protected function beforeRender(): void
    {
        parent::beforeRender();
        $this->template->showAdminLogout = true;
        $adminLocale = $this->getAdminLocale();
        $this->template->adminTranslator = $this->adminTranslatorFactory->createTranslator(
            TranslationDomain::Admin,
            $adminLocale,
        );
        $this->template->adminLocales = $this->adminLocaleProvider->getActiveLocales();
        $this->template->adminLocaleCode = $adminLocale->getCode();
        $this->template->canViewCatalog = $this->adminCatalogPermission->canView();
        $this->template->canViewMedia = $this->adminMediaPermission->canView();
        $this->template->canViewTranslations = $this->adminTranslationPermission->canView();
        $this->template->canViewTax = $this->adminTaxPermission?->canView() ?? false;
        $this->template->canViewShipping = $this->adminShippingPermission?->canView() ?? false;
        $this->template->canViewInventory = $this->adminInventoryPermission?->canView() ?? false;
    }


    /** Aktuální jazyk administrace uložený v oddělené uživatelské session. */
    protected function getAdminLocale(): Locale
    {
        $section = $this->getSession()->getSection('admin');
        $localeCode = $section->locale;

        if (is_string($localeCode)) {
            try {
                $locale = Locale::fromString($localeCode);
                if ($this->adminLocaleProvider->isActive($locale)) {
                    return $locale;
                }
            } catch (InvalidLocaleException) {
                // Neplatná nebo deaktivovaná volba se bezpečně vrátí na výchozí jazyk.
            }
        }

        return $this->adminLocaleProvider->getDefault();
    }

    /** Přepne jazyk rozhraní bez změny jazyka obsahu obchodu. */
    public function handleChangeAdminLocale(string $localeCode): void
    {
        try {
            $locale = Locale::fromString($localeCode);
        } catch (InvalidLocaleException $exception) {
            throw new BadRequestException('Neplatný jazyk administrace.', previous: $exception);
        }

        if (!$this->adminLocaleProvider->isActive($locale)) {
            throw new BadRequestException('Jazyk administrace není aktivní.');
        }

        $this->getSession()->getSection('admin')->locale = $locale->getCode();
        $this->redirect('this');
    }

    protected function createComponentLogoutForm(): Form
    {
        $translator = $this->adminTranslatorFactory->createTranslator(
            TranslationDomain::Admin,
            $this->getAdminLocale(),
        );

        $form = new Form();
        $form->setTranslator($translator);
        $form->setHtmlAttribute('class', 'd-flex');
        $form->addSubmit('logout', 'identity.logout.submit')
            ->setHtmlAttribute('class', 'btn btn-outline-secondary btn-sm');

        $form->onSuccess[] = function (Form $form, stdClass $values): void {
            $this->getUser()->logout(true);
            $this->getSession()->destroy();
            $this->redirect(':Admin:Identity:Login:default');
        };

        return $form;
    }
}
