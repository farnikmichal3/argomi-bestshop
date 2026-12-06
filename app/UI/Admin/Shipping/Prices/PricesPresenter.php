<?php

declare(strict_types=1);

namespace App\UI\Admin\Shipping\Prices;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Market\Api\Dto\MarketCurrencyOption;
use App\Modules\Market\Api\MarketFacade;
use App\Modules\Shipping\Api\Dto\ShippingMethod;
use App\Modules\Shipping\Api\Dto\ShippingMethodPrice;
use App\Modules\Shipping\Api\ShippingFacade;
use App\Modules\Shipping\Api\ShippingMethodUnavailableException;
use App\Modules\Shipping\Api\ShippingPriceUnavailableException;
use App\Modules\Shipping\Api\ShippingPermission;
use App\Modules\Translation\Api\TranslationDomain;
use App\Modules\Translation\Api\TranslatorFactory;
use App\Presentation\TranslatedPresenter;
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

    /** @var list<ShippingMethod> */
    private array $methods = [];

    /** @var list<MarketCurrencyOption> */
    private array $marketOptions = [];

    private ?ShippingMethod $selectedMethod = null;

    private ?MarketCurrencyOption $selectedMarketOption = null;

    private ?MarketContext $marketContext = null;

    private ?ShippingMethodPrice $currentPrice = null;

    private bool $priceMissing = true;

    public function __construct(
        private readonly ShippingFacade $shippingFacade,
        private readonly MarketFacade $marketFacade,
        private readonly ShippingPermission $shippingPermission,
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

    public function actionDefault(
        ?int $methodId = null,
        ?string $marketCode = null,
        ?string $currency = null,
    ): void {
        if (!$this->shippingPermission->canView()) {
            throw new ForbiddenRequestException();
        }

        $this->methods = $this->shippingFacade->findActiveMethods($this->getAdminLocale()->getCode());
        if ($this->methods === []) {
            throw new BadRequestException('Není nakonfigurován žádný aktivní způsob dopravy.');
        }

        $this->marketOptions = $this->marketFacade->findActiveCurrencyOptions();
        if ($this->marketOptions === []) {
            throw new BadRequestException('Není nakonfigurován žádný aktivní trh s aktivní měnou.');
        }

        if (($marketCode === null) !== ($currency === null)) {
            throw new BadRequestException('Trh a měnu je nutné zadat společně.');
        }

        $selectedMarket = null;
        if ($marketCode !== null && $currency !== null) {
            foreach ($this->marketOptions as $option) {
                if ($option->marketCode === $marketCode && $option->currencyCode === $currency) {
                    $selectedMarket = $option;
                    break;
                }
            }

            if ($selectedMarket === null) {
                throw new BadRequestException('Požadovaná kombinace trhu a měny není aktivní a povolená.');
            }
        } else {
            foreach ($this->marketOptions as $option) {
                if ($option->isDefault) {
                    $selectedMarket = $option;
                    break;
                }
            }

            $selectedMarket ??= $this->marketOptions[0];
        }

        $selectedMethod = null;
        if ($methodId !== null) {
            foreach ($this->methods as $method) {
                if ($method->id === $methodId) {
                    $selectedMethod = $method;
                    break;
                }
            }

            if ($selectedMethod === null) {
                throw new BadRequestException('Požadovaný způsob dopravy není aktivní nebo neexistuje.');
            }
        } else {
            $selectedMethod = $this->methods[0];
        }

        $this->selectedMethod = $selectedMethod;
        $this->selectedMarketOption = $selectedMarket;
        $this->marketContext = $this->marketFacade->resolveContext(
            $selectedMarket->marketCode,
            new Currency($selectedMarket->currencyCode, $selectedMarket->minorUnits),
        );

        try {
            $this->currentPrice = $this->shippingFacade->findMethodPrice(
                $selectedMethod->id,
                $this->marketContext,
            );
            $this->priceMissing = false;
        } catch (ShippingPriceUnavailableException) {
            $this->currentPrice = null;
            $this->priceMissing = true;
        } catch (ShippingMethodUnavailableException $exception) {
            // Metoda mohla být deaktivována mezi načtením seznamu a načtením ceny.
            throw new BadRequestException('Způsob dopravy již není aktivní.', previous: $exception);
        }

        $this->template->methods = $this->methods;
        $this->template->selectedMethod = $selectedMethod;
        $this->template->marketOptions = $this->marketOptions;
        $this->template->selectedMarketOption = $selectedMarket;
        $this->template->currentPrice = $this->currentPrice;
        $this->template->priceMissing = $this->priceMissing;
        $this->template->canManageShipping = $this->shippingPermission->canManage();
        $this->template->minorUnits = $selectedMarket->minorUnits;
        $this->template->formattedAmount = $this->currentPrice === null
            ? ''
            : $this->formatMinorAmount($this->currentPrice->amount->minorAmount, $selectedMarket->minorUnits);
        $this->template->formattedFreeFrom = $this->currentPrice?->freeFromAmount === null
            ? ''
            : $this->formatMinorAmount(
                $this->currentPrice->freeFromAmount->minorAmount,
                $selectedMarket->minorUnits,
            );
    }

    protected function createComponentSelectionForm(): Form
    {
        if ($this->selectedMethod === null || $this->selectedMarketOption === null) {
            throw new ForbiddenRequestException();
        }

        $translator = $this->translatorFactory->createTranslator(
            TranslationDomain::Catalog,
            $this->getAdminLocale(),
        );

        $methodOptions = [];
        foreach ($this->methods as $method) {
            $methodOptions[(string) $method->id] = $method->name;
        }

        $marketOptions = [];
        foreach ($this->marketOptions as $option) {
            $key = $option->marketCode . '|' . $option->currencyCode;
            $marketOptions[$key] = $option->marketName . ' · ' . $option->currencyCode
                . ($option->isDefault ? ' · ' . $translator->translate('products.pricing.default_currency') : '');
        }

        $form = new Form();
        $form->setTranslator($translator);
        $form->addSelect('methodId', 'shipping.prices.method', $methodOptions)
            ->setHtmlAttribute('class', 'form-select')
            ->setDefaultValue((string) $this->selectedMethod->id);
        $form->addSelect('marketCurrency', 'products.pricing.market_currency', $marketOptions)
            ->setHtmlAttribute('class', 'form-select')
            ->setDefaultValue($this->selectedMarketOption->marketCode . '|' . $this->selectedMarketOption->currencyCode);
        $form->addSubmit('apply', 'products.pricing.apply_market')
            ->setHtmlAttribute('class', 'btn btn-outline-primary');

        $form->onSuccess[] = function (Form $form, array $values): void {
            $methodId = filter_var($values['methodId'] ?? null, FILTER_VALIDATE_INT);
            $marketCurrency = $values['marketCurrency'] ?? null;
            if (!is_int($methodId) || !is_string($marketCurrency)) {
                $form->addError('products.pricing.invalid_market');
                return;
            }

            foreach ($this->marketOptions as $option) {
                if ($marketCurrency === $option->marketCode . '|' . $option->currencyCode) {
                    $this->redirect('default', [
                        'methodId' => $methodId,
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
            !$this->shippingPermission->canManage()
            || $this->selectedMethod === null
            || $this->selectedMarketOption === null
            || $this->marketContext === null
        ) {
            throw new ForbiddenRequestException();
        }

        $translator = $this->translatorFactory->createTranslator(
            TranslationDomain::Catalog,
            $this->getAdminLocale(),
        );

        $form = new Form();
        $form->setTranslator($translator);
        $form->addHidden('methodId')->setDefaultValue((string) $this->selectedMethod->id);
        $form->addHidden('marketCode')->setDefaultValue($this->marketContext->marketCode);
        $form->addHidden('currencyCode')->setDefaultValue($this->marketContext->currency->code);
        $form->addText('amount', 'products.pricing.amount')
            ->setHtmlAttribute('class', 'form-control font-monospace')
            ->setRequired('products.pricing.amount')
            ->setDefaultValue($this->currentPrice === null
                ? ''
                : $this->formatMinorAmount($this->currentPrice->amount->minorAmount, $this->selectedMarketOption->minorUnits));
        $form->addCheckbox('taxIncluded', 'products.pricing.tax_included')
            ->setDefaultValue($this->currentPrice->taxIncluded ?? true);
        $form->addText('freeFromAmount', 'shipping.prices.free_from')
            ->setHtmlAttribute('class', 'form-control font-monospace')
            ->setDefaultValue($this->currentPrice?->freeFromAmount === null
                ? ''
                : $this->formatMinorAmount(
                    $this->currentPrice->freeFromAmount->minorAmount,
                    $this->selectedMarketOption->minorUnits,
                ));
        $form->addText('note', 'products.pricing.audit_note')
            ->setHtmlAttribute('class', 'form-control')
            ->setMaxLength(500);
        $form->addSubmit('save', 'products.pricing.save')
            ->setHtmlAttribute('class', 'btn btn-primary');

        $selectedMethod = $this->selectedMethod;
        $selectedMarket = $this->selectedMarketOption;
        $marketContext = $this->marketContext;

        $form->onSuccess[] = function (Form $form, array $values) use (
            $translator,
            $selectedMethod,
            $selectedMarket,
            $marketContext,
        ): void {
            if (
                !$this->shippingPermission->canManage()
                || !is_string($values['methodId'] ?? null)
                || $values['methodId'] !== (string) $selectedMethod->id
                || ($values['marketCode'] ?? null) !== $marketContext->marketCode
                || ($values['currencyCode'] ?? null) !== $marketContext->currency->code
                || !is_string($values['amount'] ?? null)
                || !is_string($values['freeFromAmount'] ?? null)
                || !is_string($values['note'] ?? null)
                || !is_bool($values['taxIncluded'] ?? null)
            ) {
                throw new ForbiddenRequestException();
            }

            $adminId = filter_var($this->getUser()->getId(), FILTER_VALIDATE_INT);
            if (!is_int($adminId) || $adminId < 1) {
                throw new ForbiddenRequestException();
            }

            try {
                $amount = $this->parseMinorAmount($values['amount'], $selectedMarket->minorUnits);
                $freeFromInput = trim($values['freeFromAmount']);
                $freeFrom = $freeFromInput === ''
                    ? null
                    : $this->parseMinorAmount($freeFromInput, $selectedMarket->minorUnits);
                $note = trim($values['note']) === '' ? null : $values['note'];

                $this->shippingFacade->saveMethodPrice(
                    $selectedMethod->id,
                    $marketContext,
                    $amount,
                    $values['taxIncluded'],
                    $freeFrom,
                    $adminId,
                    $note,
                );
            } catch (InvalidArgumentException|UnexpectedValueException|ShippingMethodUnavailableException) {
                $form->addError($translator->translate('shipping.prices.save_error'));
                return;
            }

            $this->flashMessage($translator->translate('shipping.prices.save_success'), 'success');
            $this->redirect('default', [
                'methodId' => $selectedMethod->id,
                'marketCode' => $marketContext->marketCode,
                'currency' => $marketContext->currency->code,
            ]);
        };

        return $form;
    }

    private function parseMinorAmount(string $value, int $minorUnits): int
    {
        $value = trim($value);
        $fractionPattern = $minorUnits > 0
            ? '(?:[.,](\d{1,' . $minorUnits . '}))?'
            : '';

        if (preg_match('/\A(0|[1-9]\d*)' . $fractionPattern . '\z/D', $value, $matches) !== 1) {
            throw new InvalidArgumentException('Částka nemá platný nezáporný desetinný formát.');
        }

        $whole = $matches[1];
        $fraction = $matches[2] ?? '';
        $digits = ltrim($whole . str_pad($fraction, $minorUnits, '0'), '0');
        $digits = $digits === '' ? '0' : $digits;
        $amount = filter_var($digits, FILTER_VALIDATE_INT);
        if (!is_int($amount)) {
            throw new InvalidArgumentException('Částka je mimo podporovaný celočíselný rozsah.');
        }

        return $amount;
    }

    private function formatMinorAmount(int $amount, int $minorUnits): string
    {
        $digits = (string) $amount;
        if ($minorUnits === 0) {
            return $digits;
        }

        $digits = str_pad($digits, $minorUnits + 1, '0', STR_PAD_LEFT);
        return substr($digits, 0, -$minorUnits) . '.' . substr($digits, -$minorUnits);
    }
}
