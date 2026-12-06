<?php

declare(strict_types=1);

namespace App\UI\Admin\Products\Prices;

use App\Modules\Catalog\Api\Dto\ProductCustomerOptionConfigurationData;
use App\Modules\Catalog\Api\Dto\ProductEditorData;
use App\Modules\Catalog\Api\ProductCustomerOptionReader;
use App\Modules\Catalog\Api\ProductEditorReader;
use App\Modules\Catalog\Api\ProductVariantMatrixReader;
use App\Modules\Market\Api\Dto\MarketCurrencyOption;
use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Market\Api\MarketFacade;
use App\Modules\Pricing\Api\Dto\CustomerOptionPrice;
use App\Modules\Pricing\Api\Dto\VariantPrice;
use App\Modules\Pricing\Api\PriceUnavailableException;
use App\Modules\Pricing\Api\PriceWriter;
use App\Modules\Pricing\Api\PricingFacade;
use App\Modules\Pricing\Api\PricingPermission;
use App\Modules\Translation\Api\TranslationDomain;
use App\Modules\Translation\Api\TranslatorFactory;
use App\Presentation\TranslatedPresenter;
use App\Shared\Application\Transaction\Transaction;
use App\Shared\Domain\Money\Currency;
use App\UI\Admin\AdminAccessTrait;
use InvalidArgumentException;
use Nette\Application\BadRequestException;
use Nette\Application\ForbiddenRequestException;
use Nette\Application\UI\Form;
use UnexpectedValueException;

final class PricesPresenter extends TranslatedPresenter
{
    use AdminAccessTrait;

    private ?ProductEditorData $product = null;

    private ?ProductCustomerOptionConfigurationData $customerOptions = null;

    private ?MarketContext $marketContext = null;

    private ?MarketCurrencyOption $selectedMarketOption = null;

    /** @var list<MarketCurrencyOption> */
    private array $marketOptions = [];

    /**
     * @var list<array{id: int, sku: string, label: string, formKey: string, amount: string, taxIncluded: bool, missing: bool}>
     */
    private array $variantRows = [];

    /**
     * @var list<array{id: int, label: string, optionLabel: string, formKey: string, amount: string, taxIncluded: bool, missing: bool}>
     */
    private array $optionRows = [];

    public function __construct(
        private readonly ProductEditorReader $productEditorReader,
        private readonly ProductVariantMatrixReader $variantMatrixReader,
        private readonly ProductCustomerOptionReader $customerOptionReader,
        private readonly MarketFacade $marketFacade,
        private readonly PricingFacade $pricingFacade,
        private readonly PriceWriter $priceWriter,
        private readonly PricingPermission $pricingPermission,
        private readonly Transaction $transaction,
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
        return [__DIR__ . '/prices.latte'];
    }

    /** @return non-empty-list<string> */
    public function formatLayoutTemplateFiles(): array
    {
        return [dirname(__DIR__, 2) . '/@layout.latte'];
    }

    public function actionDefault(int $id, ?string $marketCode = null, ?string $currency = null): void
    {
        if (!$this->pricingPermission->canView()) {
            throw new ForbiddenRequestException();
        }

        $this->product = $this->productEditorReader->findForEdit($id);
        if ($this->product === null || $this->product->status === 'archived') {
            throw new BadRequestException('Produkt pro správu cen nebyl nalezen.');
        }

        $matrix = $this->variantMatrixReader->findForProduct($id, $this->getAdminLocale());
        if ($matrix === null) {
            throw new BadRequestException('Matice variant produktu nebyla nalezena.');
        }

        $this->customerOptions = $this->customerOptionReader->findForProduct($id);
        $this->marketOptions = $this->marketFacade->findActiveCurrencyOptions();
        if ($this->marketOptions === []) {
            throw new BadRequestException('Není nakonfigurován žádný aktivní trh s aktivní měnou.');
        }

        if (($marketCode === null) !== ($currency === null)) {
            throw new BadRequestException('Trh a měnu je nutné zadat společně.');
        }

        $selected = null;
        if ($marketCode !== null && $currency !== null) {
            foreach ($this->marketOptions as $option) {
                if ($option->marketCode === $marketCode && $option->currencyCode === $currency) {
                    $selected = $option;
                    break;
                }
            }
            if ($selected === null) {
                throw new BadRequestException('Požadovaná kombinace trhu a měny není aktivní a povolená.');
            }
        } else {
            foreach ($this->marketOptions as $option) {
                if ($option->isDefault) {
                    $selected = $option;
                    break;
                }
            }
            $selected ??= $this->marketOptions[0];
        }

        $this->selectedMarketOption = $selected;
        $currencyValue = new Currency($selected->currencyCode, $selected->minorUnits);
        $this->marketContext = $this->marketFacade->resolveContext($selected->marketCode, $currencyValue);

        $this->variantRows = [];
        foreach ($matrix->combinations as $combination) {
            if ($combination->variantId === null) {
                continue;
            }

            $price = null;
            try {
                $price = $this->pricingFacade->findVariantPrice($combination->variantId, $this->marketContext);
            } catch (PriceUnavailableException) {
                // Chybějící cena zůstává výslovně prázdná; nikdy se nepovažuje za nulu.
                $price = null;
            }

            $this->variantRows[] = [
                'id' => $combination->variantId,
                'sku' => $combination->sku ?? ('VAR-' . $combination->variantId),
                'label' => $combination->label,
                'formKey' => 'v' . $combination->variantId,
                'amount' => $price instanceof VariantPrice
                    ? $this->formatMinorAmount($price->amount->minorAmount, $selected->minorUnits)
                    : '',
                'taxIncluded' => $price->taxIncluded ?? true,
                'missing' => $price === null,
            ];
        }

        $this->optionRows = [];
        foreach ($this->customerOptions->options ?? [] as $option) {
            $optionLabel = $option->translations[$this->getAdminLocale()->getCode()] ?? $option->code;
            foreach ($option->values as $value) {
                $price = null;
                try {
                    $price = $this->pricingFacade->findCustomerOptionPrice($value->id, $this->marketContext);
                } catch (PriceUnavailableException) {
                    // Nulový rozdíl je platná cena; chybějící záznam zůstává prázdný.
                    $price = null;
                }

                $this->optionRows[] = [
                    'id' => $value->id,
                    'label' => $value->translations[$this->getAdminLocale()->getCode()] ?? $value->code,
                    'optionLabel' => $optionLabel,
                    'formKey' => 'o' . $value->id,
                    'amount' => $price instanceof CustomerOptionPrice
                        ? $this->formatMinorAmount($price->delta->minorAmount, $selected->minorUnits)
                        : '',
                    'taxIncluded' => $price?->taxIncluded ?? true,
                    'missing' => $price === null,
                ];
            }
        }

        $this->template->product = $this->product;
        $this->template->variantRows = $this->variantRows;
        $this->template->optionRows = $this->optionRows;
        $this->template->marketOptions = $this->marketOptions;
        $this->template->selectedMarketOption = $selected;
        $this->template->canManagePricing = $this->pricingPermission->canManage();
        $this->template->minorUnits = $selected->minorUnits;
    }

    protected function createComponentMarketForm(): Form
    {
        if ($this->product === null || $this->selectedMarketOption === null) {
            throw new ForbiddenRequestException();
        }

        $options = [];
        $translator = $this->translatorFactory->createTranslator(TranslationDomain::Catalog, $this->getAdminLocale());
        foreach ($this->marketOptions as $option) {
            $key = $option->marketCode . '|' . $option->currencyCode;
            $options[$key] = $option->marketName . ' · ' . $option->currencyCode
                . ($option->isDefault ? ' · ' . $translator->translate('products.pricing.default_currency') : '');
        }

        $form = new Form();
        $form->setTranslator($this->translatorFactory->createTranslator(
            TranslationDomain::Catalog,
            $this->getAdminLocale(),
        ));
        $form->addSelect('marketCurrency', 'products.pricing.market_currency', $options)
            ->setHtmlAttribute('class', 'form-select')
            ->setDefaultValue($this->selectedMarketOption->marketCode . '|' . $this->selectedMarketOption->currencyCode);
        $form->addSubmit('apply', 'products.pricing.apply_market')
            ->setHtmlAttribute('class', 'btn btn-outline-primary');
        $form->onSuccess[] = function (Form $form, array $values): void {
            $selection = $values['marketCurrency'] ?? null;
            if (!is_string($selection)) {
                $form->addError('products.pricing.invalid_market');
                return;
            }

            foreach ($this->marketOptions as $option) {
                if ($selection === $option->marketCode . '|' . $option->currencyCode) {
                    $this->redirect('default', [
                        'id' => $this->product?->id,
                        'marketCode' => $option->marketCode,
                        'currency' => $option->currencyCode,
                    ]);
                }
            }

            $form->addError('products.pricing.invalid_market');
        };

        return $form;
    }

    protected function createComponentPriceForm(): Form
    {
        if (
            !$this->pricingPermission->canManage()
            || $this->product === null
            || $this->marketContext === null
            || $this->selectedMarketOption === null
        ) {
            throw new ForbiddenRequestException();
        }

        $translator = $this->translatorFactory->createTranslator(
            TranslationDomain::Catalog,
            $this->getAdminLocale(),
        );

        $form = new Form();
        $form->setTranslator($translator);
        $form->addHidden('productId')->setDefaultValue((string) $this->product->id);
        $form->addHidden('marketCode')->setDefaultValue($this->marketContext->marketCode);
        $form->addHidden('currencyCode')->setDefaultValue($this->marketContext->currency->code);
        $form->addText('note', 'products.pricing.audit_note')
            ->setHtmlAttribute('class', 'form-control')
            ->setMaxLength(500);

        $variants = $form->addContainer('variants');
        foreach ($this->variantRows as $row) {
            $item = $variants->addContainer($row['formKey']);
            $item->addText('amount', 'products.pricing.amount')
                ->setHtmlAttribute('class', 'form-control form-control-sm font-monospace')
                ->setDefaultValue($row['amount']);
            $item->addCheckbox('taxIncluded', 'products.pricing.tax_included')
                ->setDefaultValue($row['taxIncluded']);
        }

        $options = $form->addContainer('options');
        foreach ($this->optionRows as $row) {
            $item = $options->addContainer($row['formKey']);
            $item->addText('amount', 'products.pricing.delta')
                ->setHtmlAttribute('class', 'form-control form-control-sm font-monospace')
                ->setDefaultValue($row['amount']);
            $item->addCheckbox('taxIncluded', 'products.pricing.tax_included')
                ->setDefaultValue($row['taxIncluded']);
        }

        $form->addSubmit('save', 'products.pricing.save')
            ->setHtmlAttribute('class', 'btn btn-primary');
        $marketContext = $this->marketContext;
        $selectedMarketOption = $this->selectedMarketOption;
        $productId = $this->product->id;
        $form->onSuccess[] = function (Form $form, array $values) use (
            $translator,
            $marketContext,
            $selectedMarketOption,
            $productId,
        ): void {
            if (
                !$this->pricingPermission->canManage()
                || !is_string($values['productId'] ?? null)
                || (int) $values['productId'] !== $productId
                || ($values['marketCode'] ?? null) !== $marketContext->marketCode
                || ($values['currencyCode'] ?? null) !== $marketContext->currency->code
            ) {
                throw new ForbiddenRequestException();
            }

            $adminId = filter_var($this->getUser()->getId(), FILTER_VALIDATE_INT);
            if (!is_int($adminId) || $adminId < 1) {
                throw new ForbiddenRequestException();
            }

            $note = $values['note'] ?? null;
            if (!is_string($note)) {
                $form->addError($translator->translate('products.pricing.save_error'));
                return;
            }
            $note = trim($note) === '' ? null : $note;

            try {
                $this->transaction->run(function () use ($values, $adminId, $note, $marketContext, $selectedMarketOption): void {
                    $submittedVariants = $values['variants'] ?? null;
                    $submittedOptions = $values['options'] ?? null;
                    if (!is_array($submittedVariants) || !is_array($submittedOptions)) {
                        throw new InvalidArgumentException('Ceník neobsahuje očekávanou strukturu formuláře.');
                    }

                    foreach ($this->variantRows as $row) {
                        $submitted = $submittedVariants[$row['formKey']] ?? null;
                        if (!is_array($submitted) || !is_string($submitted['amount'] ?? null) || !is_bool($submitted['taxIncluded'] ?? null)) {
                            throw new InvalidArgumentException('Neplatná data ceny varianty.');
                        }

                        $amount = $this->parseMinorAmount(
                            $submitted['amount'],
                            $selectedMarketOption->minorUnits,
                            false,
                        );
                        $this->priceWriter->saveVariantPrice(
                            $row['id'],
                            $marketContext,
                            $amount,
                            $submitted['taxIncluded'],
                            $adminId,
                            $note,
                        );
                    }

                    foreach ($this->optionRows as $row) {
                        $submitted = $submittedOptions[$row['formKey']] ?? null;
                        if (!is_array($submitted) || !is_string($submitted['amount'] ?? null) || !is_bool($submitted['taxIncluded'] ?? null)) {
                            throw new InvalidArgumentException('Neplatná data příplatku zákaznické volby.');
                        }

                        $delta = $this->parseMinorAmount(
                            $submitted['amount'],
                            $selectedMarketOption->minorUnits,
                            true,
                        );
                        $this->priceWriter->saveCustomerOptionPrice(
                            $row['id'],
                            $marketContext,
                            $delta,
                            $submitted['taxIncluded'],
                            $adminId,
                            $note,
                        );
                    }
                });
            } catch (InvalidArgumentException|UnexpectedValueException) {
                $form->addError($translator->translate('products.pricing.save_error'));
                return;
            }

            $this->flashMessage($translator->translate('products.pricing.save_success'), 'success');
            $this->redirect('default', [
                'id' => $productId,
                'marketCode' => $marketContext->marketCode,
                'currency' => $marketContext->currency->code,
            ]);
        };

        return $form;
    }

    private function parseMinorAmount(string $value, int $minorUnits, bool $allowNegative): int
    {
        $value = trim($value);
        $fractionPattern = $minorUnits > 0
            ? '(?:[.,](\\d{1,' . $minorUnits . '}))?'
            : '';
        $signPattern = $allowNegative ? '(-?)' : '()';
        if (preg_match('/\\A' . $signPattern . '(0|[1-9]\\d*)' . $fractionPattern . '\\z/D', $value, $matches) !== 1) {
            throw new InvalidArgumentException('Částka nemá platný desetinný formát.');
        }

        $negative = ($matches[1] ?? '') === '-';
        $whole = $matches[2] ?? '';
        $fraction = $matches[3] ?? '';
        $digits = ltrim($whole . str_pad($fraction, $minorUnits, '0'), '0');
        $digits = $digits === '' ? '0' : $digits;
        $normalized = ($negative && $digits !== '0' ? '-' : '') . $digits;
        $amount = filter_var($normalized, FILTER_VALIDATE_INT);
        if (!is_int($amount)) {
            throw new InvalidArgumentException('Částka je mimo podporovaný celočíselný rozsah.');
        }

        return $amount;
    }

    private function formatMinorAmount(int $amount, int $minorUnits): string
    {
        $raw = (string) $amount;
        $negative = str_starts_with($raw, '-');
        $digits = $negative ? substr($raw, 1) : $raw;
        if ($minorUnits === 0) {
            return ($negative ? '-' : '') . $digits;
        }

        $digits = str_pad($digits, $minorUnits + 1, '0', STR_PAD_LEFT);
        $whole = substr($digits, 0, -$minorUnits);
        $fraction = substr($digits, -$minorUnits);

        return ($negative ? '-' : '') . $whole . '.' . $fraction;
    }
}
