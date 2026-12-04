<?php

declare(strict_types=1);

namespace App\UI\Admin\Tax;

use App\Modules\Market\Api\MarketFacade;
use App\Modules\Market\Api\MarketCurrencyNotAllowedException;
use App\Modules\Market\Api\MarketInactiveException;
use App\Modules\Market\Api\MarketNotFoundException;
use App\Modules\Tax\Api\Dto\TaxProfileOverview;
use App\Modules\Tax\Api\TaxFacade;
use App\Modules\Tax\Api\TaxPermission;
use App\Modules\Translation\Api\TranslationDomain;
use App\Presentation\TranslatedPresenter;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\CurrencyProvider;
use App\UI\Admin\AdminAccessTrait;
use Nette\Application\BadRequestException;
use Nette\Application\ForbiddenRequestException;

final class TaxPresenter extends TranslatedPresenter
{
    use AdminAccessTrait;

    /** @var list<TaxProfileOverview> */
    private array $profileOverviews = [];

    private ?string $marketError = null;

    public function __construct(
        private readonly TaxFacade $taxFacade,
        private readonly MarketFacade $marketFacade,
        private readonly CurrencyProvider $currencyProvider,
        private readonly TaxPermission $taxPermission,
    ) {
        parent::__construct();
    }

    protected function getTranslationDomain(): TranslationDomain
    {
        return TranslationDomain::Admin;
    }

    public function renderDefault(?string $marketCode = null, ?string $currencyCode = null): void
    {
        if (!$this->taxPermission->canView()) {
            throw new ForbiddenRequestException();
        }

        $marketCode = $marketCode === null || trim($marketCode) === '' ? 'CZ' : strtoupper(trim($marketCode));
        $currencyCode = $currencyCode === null || trim($currencyCode) === '' ? 'CZK' : strtoupper(trim($currencyCode));

        $activeCurrencies = $this->currencyProvider->getActive();
        $currencyOptions = [];
        foreach ($activeCurrencies as $currency) {
            $currencyOptions[$currency->code] = $currency->code;
        }

        if (!isset($currencyOptions[$currencyCode])) {
            throw new BadRequestException('Neplatná nebo neaktivní měna.');
        }

        $this->template->marketCode = $marketCode;
        $this->template->currencyCode = $currencyCode;
        $this->template->currencyOptions = $currencyOptions;
        $this->template->canManage = $this->taxPermission->canManage();

        try {
            $marketContext = $this->marketFacade->resolveContext(
                $marketCode,
                $this->findCurrency($activeCurrencies, $currencyCode),
            );
            $this->profileOverviews = $this->taxFacade->findProfileOverviews($marketContext);
        } catch (\InvalidArgumentException | \UnexpectedValueException $exception) {
            $this->marketError = 'tax.market.invalid';
        } catch (MarketNotFoundException | MarketInactiveException | MarketCurrencyNotAllowedException | \\InvalidArgumentException | \\UnexpectedValueException) {
            $this->marketError = 'tax.market.invalid';
        }

        $this->template->profileOverviews = $this->profileOverviews;
        $this->template->marketError = $this->marketError;
    }

    /**
     * @param list<Currency> $currencies
     */
    private function findCurrency(array $currencies, string $currencyCode): Currency
    {
        foreach ($currencies as $currency) {
            if ($currency->code === $currencyCode) {
                return $currency;
            }
        }

        throw new BadRequestException('Měna není aktivní.');
    }
}
