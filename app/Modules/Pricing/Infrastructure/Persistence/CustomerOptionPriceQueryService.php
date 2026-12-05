<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Pricing\Api\CustomerOptionPriceReader;
use App\Modules\Pricing\Api\PriceSubjectType;
use App\Modules\Pricing\Api\PriceUnavailableException;
use App\Modules\Pricing\Api\Dto\CustomerOptionPrice;
use App\Shared\Domain\Money\Money;
use InvalidArgumentException;
use Nette\Database\Explorer;
use UnexpectedValueException;

/**
 * Načítá příplatky zákaznických voleb přes Nette Database Explorer.
 *
 * Čte pouze cenový záznam z option_value_price. Klasifikace zákaznické
 * volby zůstává ve vlastnictví Catalogu a přes Pricing se nepřenáší.
 * ActiveRow objekty zůstávají uvnitř persistence vrstvy.
 */
final readonly class CustomerOptionPriceQueryService implements CustomerOptionPriceReader
{
    public function __construct(private Explorer $database) {}

    public function findPrice(int $productOptionValueId, MarketContext $marketContext): CustomerOptionPrice
    {
        if ($productOptionValueId < 1) {
            throw new InvalidArgumentException('ID hodnoty zákaznické volby musí být kladné.');
        }

        $currency = $marketContext->currency;

        $currencyRow = $this->database->table('currency')
            ->where('code', $currency->code)
            ->where('is_active', 1)
            ->fetch();

        if ($currencyRow === null) {
            throw new InvalidArgumentException('Měna není aktivní nebo není registrována v obchodním katalogu.');
        }

        $minorUnits = $this->readUnsignedInteger($currencyRow->minor_units, 'currency.minor_units');
        if ($minorUnits !== $currency->minorUnits) {
            throw new InvalidArgumentException('Přesnost předané měny neodpovídá obchodnímu katalogu.');
        }

        $priceRow = $this->database->table('option_value_price')
            ->where('product_option_value_id', $productOptionValueId)
            ->where('sales_market_id', $marketContext->marketId)
            ->where('currency', $currency->code)
            ->fetch();

        if ($priceRow === null) {
            throw new PriceUnavailableException(
                PriceSubjectType::CUSTOMER_OPTION_VALUE,
                $productOptionValueId,
                $marketContext,
            );
        }

        if (!is_string($priceRow->currency) || $priceRow->currency !== $currency->code) {
            throw new UnexpectedValueException('Příplatek zákaznické volby obsahuje neočekávaný kód měny.');
        }

        return new CustomerOptionPrice(
            $productOptionValueId,
            $marketContext->marketId,
            new Money(
                $this->readSignedInteger($priceRow->delta_minor, 'option_value_price.delta_minor'),
                $currency,
            ),
            $this->readBoolean($priceRow->tax_included),
        );
    }

    private function readUnsignedInteger(mixed $value, string $field): int
    {
        if (is_int($value) && $value >= 0) {
            return $value;
        }

        if (is_string($value) && preg_match('/\A\d+\z/', $value) === 1) {
            $normalized = ltrim($value, '0');
            $normalized = $normalized === '' ? '0' : $normalized;
            $maxInteger = (string) PHP_INT_MAX;

            if (
                strlen($normalized) < strlen($maxInteger)
                || (strlen($normalized) === strlen($maxInteger) && strcmp($normalized, $maxInteger) <= 0)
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

    private function readSignedInteger(mixed $value, string $field): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (!is_string($value) || preg_match('/\A-?\d+\z/', $value) !== 1) {
            throw new UnexpectedValueException(sprintf(
                'Databázové pole %s neobsahuje přesnou celočíselnou hodnotu (typ: %s).',
                $field,
                get_debug_type($value),
            ));
        }

        $negative = str_starts_with($value, '-');
        $digits = $negative ? substr($value, 1) : $value;
        $normalized = ltrim($digits, '0');
        $normalized = $normalized === '' ? '0' : $normalized;
        $limit = $negative ? substr((string) PHP_INT_MIN, 1) : (string) PHP_INT_MAX;

        if (
            strlen($normalized) > strlen($limit)
            || (strlen($normalized) === strlen($limit) && strcmp($normalized, $limit) > 0)
        ) {
            throw new UnexpectedValueException(sprintf('Databázové pole %s překračuje rozsah PHP integeru.', $field));
        }

        return (int) $value;
    }

    private function readBoolean(mixed $value): bool
    {
        if ($value === true || $value === 1 || $value === '1') {
            return true;
        }

        if ($value === false || $value === 0 || $value === '0') {
            return false;
        }

        throw new UnexpectedValueException('Příplatek zákaznické volby obsahuje neplatný příznak tax_included.');
    }
}
