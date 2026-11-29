<?php

declare(strict_types=1);

namespace App\UI\Admin\Products\Templates;

use App\Modules\Catalog\Api\CatalogPermission;
use App\Modules\Catalog\Api\Dto\ProductEditorData;
use App\Modules\Catalog\Api\ProductAdminStatus;
use App\Modules\Catalog\Api\ProductEditorReader;
use App\Modules\Catalog\Api\ProductLifecycleWriter;
use App\Modules\Catalog\Api\ProductTemplateReader;
use App\Modules\Translation\Api\TranslationDomain;
use App\Modules\Translation\Api\TranslatorFactory;
use App\Presentation\TranslatedPresenter;
use App\Shared\Domain\Locale\InvalidLocaleException;
use App\Shared\Domain\Locale\Locale;
use App\Shared\Domain\Locale\LocaleProvider;
use App\UI\Admin\AdminAccessTrait;
use InvalidArgumentException;
use Nette\Application\BadRequestException;
use Nette\Application\ForbiddenRequestException;
use Nette\Application\UI\Form;

final class TemplatesPresenter extends TranslatedPresenter
{
    use AdminAccessTrait;

    private string $actionType = '';

    private ?ProductEditorData $product = null;

    public function __construct(
        private readonly CatalogPermission $catalogPermission,
        private readonly ProductTemplateReader $productTemplateReader,
        private readonly ProductEditorReader $productEditorReader,
        private readonly ProductLifecycleWriter $productLifecycleWriter,
        private readonly LocaleProvider $localeProvider,
        private readonly TranslatorFactory $translatorFactory,
    ) {
        parent::__construct();
    }

    protected function getTranslationDomain(): TranslationDomain
    {
        return TranslationDomain::Catalog;
    }

    /**
     * Šablony tohoto presenteru leží přímo vedle něj.
     *
     * Nadřazená složka Products obsahuje adresář Templates, jehož název
     * koliduje se standardní složkou templates na Windows.
     *
     * @return non-empty-list<string>
     */
    public function formatTemplateFiles(): array
    {
        return [__DIR__ . '/' . $this->getView() . '.latte'];
    }

    /**
     * Vnořený presenter používá společný layout administrace.
     *
     * @return non-empty-list<string>
     */
    public function formatLayoutTemplateFiles(): array
    {
        return [dirname(dirname(__DIR__)) . '/@layout.latte'];
    }

    public function renderDefault(): void
    {
        if (!$this->catalogPermission->canView()) {
            throw new ForbiddenRequestException();
        }

        $this->template->canManage = $this->catalogPermission->canManage();
        $this->template->templates = $this->productTemplateReader->findTemplates($this->resolveLocale());
    }

    public function actionMark(int $id): void
    {
        $this->assertCanManage();
        $this->product = $this->loadProduct($id);
        if ($this->product->status !== ProductAdminStatus::Draft->value
            || $this->productTemplateReader->isTemplate($id)) {
            $this->redirectWithWarning();
        }

        $this->actionType = 'mark';
        $this->prepareActionTemplate();
    }

    public function actionRemove(int $id): void
    {
        $this->assertCanManage();
        $this->product = $this->loadProduct($id);
        if (!$this->productTemplateReader->isTemplate($id)) {
            $this->redirectWithWarning();
        }

        $this->actionType = 'remove';
        $this->prepareActionTemplate();
    }

    public function actionCreateFrom(int $id): void
    {
        $this->assertCanManage();
        $this->product = $this->loadProduct($id);
        if (!$this->productTemplateReader->isTemplate($id)) {
            $this->redirectWithWarning();
        }

        $this->actionType = 'create';
        $this->prepareActionTemplate();
    }

    protected function createComponentTemplateActionForm(): Form
    {
        $this->assertCanManage();
        if ($this->product === null || !in_array($this->actionType, ['mark', 'remove', 'create'], true)) {
            throw new ForbiddenRequestException();
        }

        $translator = $this->translatorFactory->createTranslator(
            TranslationDomain::Catalog,
            $this->resolveLocale(),
        );
        $form = new Form();
        $form->setTranslator($translator);
        $form->addHidden('productId')->setDefaultValue((string) $this->product->id);
        $form->addSubmit('confirm', 'products.templates.confirm')
            ->setHtmlAttribute('class', 'btn btn-primary');

        $form->onSuccess[] = function (Form $form, array $values) use ($translator): void {
            $this->assertCanManage();
            if ($this->product === null
                || !is_string($values['productId'] ?? null)
                || (int) $values['productId'] !== $this->product->id) {
                throw new ForbiddenRequestException();
            }

            try {
                if ($this->actionType === 'mark') {
                    $this->productLifecycleWriter->markAsTemplate($this->product->id);
                    $this->flashMessage($translator->translate('products.templates.mark.success'), 'success');
                    $this->redirect('default');
                }

                if ($this->actionType === 'remove') {
                    $this->productLifecycleWriter->removeTemplate($this->product->id);
                    $this->flashMessage($translator->translate('products.templates.remove.success'), 'success');
                    $this->redirect(':Admin:Products:edit', $this->product->id);
                }

                if ($this->actionType === 'create') {
                    $newProductId = $this->productLifecycleWriter->createCopyFromTemplate($this->product->id);
                    $this->flashMessage($translator->translate('products.templates.create.success'), 'success');
                    $this->redirect(':Admin:Products:edit', $newProductId);
                }
            } catch (InvalidArgumentException) {
                $form->addError($translator->translate('products.templates.error.invalid'));
            }
        };

        return $form;
    }

    private function assertCanManage(): void
    {
        if (!$this->catalogPermission->canManage()) {
            throw new ForbiddenRequestException();
        }
    }

    private function loadProduct(int $id): ProductEditorData
    {
        $product = $this->productEditorReader->findForEdit($id);
        if ($product === null) {
            $translator = $this->translatorFactory->createTranslator(
                TranslationDomain::Catalog,
                $this->resolveLocale(),
            );
            $this->flashMessage($translator->translate('products.editor.not_found'), 'warning');
            $this->redirect(':Admin:Products:default');
        }

        return $product;
    }

    private function prepareActionTemplate(): void
    {
        if ($this->product === null) {
            throw new ForbiddenRequestException();
        }

        $localeCode = $this->resolveLocale()->getCode();
        $this->template->product = $this->product;
        $this->template->productName = $this->product->translations[$localeCode]['name'] ?? $this->product->code;
        $this->template->actionType = $this->actionType;
        $this->setView('action');
    }

    private function redirectWithWarning(): never
    {
        $translator = $this->translatorFactory->createTranslator(
            TranslationDomain::Catalog,
            $this->resolveLocale(),
        );
        $this->flashMessage($translator->translate('products.templates.error.invalid'), 'warning');
        $this->redirect(':Admin:Products:default');
    }

    private function resolveLocale(): Locale
    {
        $language = $this->getParameter('lang');
        if ($language === null) {
            return $this->localeProvider->getDefault();
        }
        if (!is_string($language)) {
            throw new BadRequestException('Neplatný jazyk požadavku.');
        }
        try {
            $locale = Locale::fromString($language);
        } catch (InvalidLocaleException $exception) {
            throw new BadRequestException('Neplatný jazyk požadavku.', previous: $exception);
        }
        if (!$this->localeProvider->isActive($locale)) {
            throw new BadRequestException('Požadovaný jazyk není aktivní.');
        }
        return $locale;
    }
}
