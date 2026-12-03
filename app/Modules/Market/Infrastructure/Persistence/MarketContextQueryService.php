<?php

declare(strict_types=1);

namespace App\Modules\Market\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Market\Api\MarketContextReader;
use App\Modules\Market\Api\MarketCurrencyNotAllowedException;
use App\Modules\Market\Api\MarketInactiveException;
use App\Modules\Market\Api\MarketNotFoundException;
use App\Shared\Domain\Money\Currency;
use InvalidArgumentException;
use Nette\Database\Explorer;
use UnexpectedValueException;

/**
 * Načítá explicitní tržní kontext přes Nette Database Explorer.
 *
 * Globální katalog měn slouží pouze k ověření kódu a přesnosti; povolení
 * měny se vždy kontroluje ve vazební tabulce sales_market_currency.
 */
final readonly class MarketContextQueryService implements MarketContextReader
{
    public function __construct(private Explorer $database) {}

    public function resolve(string $marketCode, Currency $currency): MarketContext
    {
        if (preg_match('/\A[A-Z0-9_-]{2,32}\z/', $marketCode) !== 1) {
            throw new InvalidArgumentException('Kód prodejního trhu má neplatný formát.');
        }

        $market = $this->database->table('sales_market')
            ->where('code', $marketCode)
            ->fetch();

        if ($market === null) {
            throw new MarketNotFoundException();
        }

        if (!$this->readBoolean($market->is_active, 'sales_market.is_active')) {
            throw new MarketInactiveException();
        }

        $marketId = $this->readPositiveInteger($market->id, 'sales_market.id');
        $countryCode = $this->readString($market->country_code, 'sales_market.country_code');
        $defaultLocale = $this->readString($market->default_locale, 'sales_market.default_locale');

        $currencyRow = $this->database->table('currency')
            ->where('code', $currency->code)
            ->where('is_active', 1)
            ->fetch();

        if ($currencyRow === null) {
            throw new InvalidArgumentException('Měna není aktivní nebo není registrována v globálním katalogu.');
        }

        $minorUnits = $this->readNonNegativeInteger($currencyRow->minor_units, 'currency.minor_units');
        if ($minorUnits !== $currency->minorUnits) {
            throw new InvalidArgumentException('Přesnost předané měny neodpovídá globálnímu katalogu.');
        }

        $allowedCurrency = $this->database->table('sales_market_currency')
            ->where('sales_market_id', $marketId)
            ->where('currency_code', $currency->code)
            ->fetch();

        if ($allowedCurrency === null) {
            throw new MarketCurrencyNotAllowedException();
        }

        return new MarketContext(
            $marketId,
            $marketCode,
            $countryCode,
            $defaultLocale,
            $currency,
        );
    }

    private function readString(mixed $value, string $field): string
    {
        if (!is_string($value) || $value === '') {
            throw new UnexpectedValueException(sprintf('Databázové pole %s neobsahuje neprázdný text.', $field));
        }

        return $value;
    }

    private function readPositiveInteger(mixed $value, string $field): int
    {
        $integer = $this->readNonNegativeInteger($value, $field);
        if ($integer < 1) {
            throw new UnexpectedValueException(sprintf('Databázové pole %s musí být kladné.', $field));
        }

        return $integer;
    }

    private function readNonNegativeInteger(mixed $value, string $field): int
    {
        if (is_int($value) && $value >= 0) {
            return $value;
        }

        if (is_string($value) && preg_match('/\A\d+\z/', $value) === 1) {
            $normalized = ltrim($value, '0');
            $normalized = $normalized === '' ? '0' : $normalized;
            $maximum = (string) PHP_INT_MAX;

            if (
                strlen($normalized) < strlen($maximum)
                || (strlen($normalized) === strlen($maximum) && strcmp($normalized, $maximum) <= 0)
            ) {
                return (int) $normalized;
            }
        }

        throw new UnexpectedValueException(sprintf(
            'Databázové pole %s neobsahuje nezápornou přesnou celočíselnou hodnotu (typ: %s).',
            $field,
            get_debug_type($value),
        ));
    }

    private function readBoolean(mixed $value, string $field): bool
    {
        if ($value === true || $value === 1 || $value === '1') {
            return true;
        }

        if ($value === false || $value === 0 || $value === '0') {
            return false;
        }

        throw new UnexpectedValueException(sprintf('Databázové pole %s neobsahuje boolean.', $field));
    }
}
