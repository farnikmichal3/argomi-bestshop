<?php

declare(strict_types=1);

namespace App\UI\Admin\Inventory;

use App\Modules\Inventory\Api\Dto\StockItemOverviewDto;
use App\Modules\Inventory\Api\InventoryFacade;
use App\Modules\Inventory\Api\InventoryPermission;
use App\Modules\Inventory\Api\InvalidStockMovementException;
use App\Modules\Translation\Api\TranslationDomain;
use App\Modules\Translation\Api\TranslatorFactory;
use App\Presentation\TranslatedPresenter;
use App\Shared\Domain\Quantity\Quantity;
use App\UI\Admin\AdminAccessTrait;
use InvalidArgumentException;
use Nette\Application\BadRequestException;
use Nette\Application\ForbiddenRequestException;
use Nette\Application\UI\Form;
use OverflowException;
use stdClass;

final class InventoryPresenter extends TranslatedPresenter
{
    use AdminAccessTrait;

    /** @var list<StockItemOverviewDto> */
    private array $stockItems = [];

    public function __construct(
        private readonly InventoryFacade $inventoryFacade,
        private readonly InventoryPermission $inventoryPermission,
        private readonly TranslatorFactory $translatorFactory,
    ) {
        parent::__construct();
    }

    protected function getTranslationDomain(): TranslationDomain
    {
        return TranslationDomain::Catalog;
    }

    /** @return non-empty-list<string> */
    public function formatTemplateFiles(): array
    {
        return [__DIR__ . '/default.latte'];
    }

    /** @return non-empty-list<string> */
    public function formatLayoutTemplateFiles(): array
    {
        return [dirname(__DIR__) . '/@layout.latte'];
    }

    public function renderDefault(?int $variantId = null): void
    {
        if (!$this->inventoryPermission->canView()) {
            throw new ForbiddenRequestException();
        }

        if ($variantId !== null && $variantId < 1) {
            throw new BadRequestException('Neplatné ID varianty.');
        }

        $locale = $this->getAdminLocale()->getCode();
        $this->stockItems = $this->inventoryFacade->getStockOverview($locale);

        $this->template->stockItems = $this->stockItems;
        $this->template->movements = $this->inventoryFacade->getMovementHistory($locale, $variantId, 100);
        $this->template->selectedVariantId = $variantId;
        $this->template->canManageInventory = $this->inventoryPermission->canManage();
    }

    protected function createComponentReceiptForm(): Form
    {
        return $this->createMovementForm('receipt');
    }

    protected function createComponentReturnForm(): Form
    {
        return $this->createMovementForm('return');
    }

    protected function createComponentAdjustmentForm(): Form
    {
        return $this->createMovementForm('adjustment');
    }

    private function createMovementForm(string $movement): Form
    {
        if (!$this->inventoryPermission->canManage()) {
            throw new ForbiddenRequestException();
        }

        $translator = $this->translatorFactory->createTranslator(
            TranslationDomain::Catalog,
            $this->getAdminLocale(),
        );

        if ($this->stockItems === []) {
            $this->stockItems = $this->inventoryFacade->getStockOverview($this->getAdminLocale()->getCode());
        }

        $variantOptions = [];
        foreach ($this->stockItems as $item) {
            if (!$item->trackStock) {
                continue;
            }

            $variantOptions[(string) $item->variantId] = $item->productName . ' · ' . $item->sku;
        }

        $form = new Form();
        $form->setTranslator($translator);
        $form->addSelect('variantId', 'inventory.form.variant', $variantOptions)
            ->setPrompt('inventory.form.variant_prompt')
            ->setHtmlAttribute('class', 'form-select')
            ->setRequired('inventory.form.variant_required');
        $form->addText('quantity', 'inventory.form.quantity')
            ->setHtmlAttribute('class', 'form-control font-monospace')
            ->setRequired('inventory.form.quantity_required')
            ->setMaxLength(16);
        $form->addText('note', 'inventory.form.note')
            ->setHtmlAttribute('class', 'form-control')
            ->setMaxLength(255);
        $form->addSubmit('save', 'inventory.form.submit')
            ->setHtmlAttribute('class', 'btn btn-primary');

        $form->onSuccess[] = function (Form $form, stdClass $values) use ($movement, $translator): void {
            if (!$this->inventoryPermission->canManage()) {
                throw new ForbiddenRequestException();
            }

            $variantId = filter_var($values->variantId ?? null, FILTER_VALIDATE_INT);
            if (!is_int($variantId) || $variantId < 1
                || !is_string($values->quantity ?? null)
                || !is_string($values->note ?? null)
            ) {
                $form->addError($translator->translate('inventory.form.invalid'));
                return;
            }

            $adminId = filter_var($this->getUser()->getId(), FILTER_VALIDATE_INT);
            if (!is_int($adminId) || $adminId < 1) {
                throw new ForbiddenRequestException();
            }

            try {
                $quantity = $this->parseQuantity($values->quantity, $movement === 'adjustment');
                $note = trim($values->note) === '' ? null : $values->note;

                if ($movement === 'receipt') {
                    if ($quantity->milliUnits <= 0) {
                        throw new InvalidArgumentException('Příjem musí být kladný.');
                    }
                    $this->inventoryFacade->receiveStock($variantId, $quantity, $adminId, $note);
                } elseif ($movement === 'return') {
                    if ($quantity->milliUnits <= 0) {
                        throw new InvalidArgumentException('Vratka musí být kladná.');
                    }
                    $this->inventoryFacade->returnStock($variantId, $quantity, $adminId, $note);
                } else {
                    if ($quantity->isZero()) {
                        throw new InvalidArgumentException('Korekce nesmí být nulová.');
                    }
                    $this->inventoryFacade->adjustStock($variantId, $quantity, $adminId, $note);
                }
            } catch (InvalidArgumentException|OverflowException|InvalidStockMovementException) {
                $form->addError($translator->translate('inventory.form.save_error'));
                return;
            }

            $this->flashMessage($translator->translate('inventory.form.save_success'), 'success');
            $this->redirect('default', ['variantId' => $variantId]);
        };

        return $form;
    }

    private function parseQuantity(string $value, bool $allowNegative): Quantity
    {
        $pattern = $allowNegative
            ? '/\\A-?\\d+(?:\\.\\d{1,3})?\\z/D'
            : '/\\A\\d+(?:\\.\\d{1,3})?\\z/D';

        if (preg_match($pattern, $value) !== 1) {
            throw new InvalidArgumentException('Množství nemá platný desetinný formát.');
        }

        return Quantity::fromDecimal($value);
    }
}
