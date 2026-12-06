<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Shipping\Api\Dto\ShippingMethodPrice;
use App\Modules\Shipping\Api\ShippingMethodPriceReader;
use App\Modules\Shipping\Api\ShippingMethodUnavailableException;
use App\Modules\Shipping\Api\ShippingPriceUnavailableException;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\Money;
use InvalidArgumentException;
use Nette\Database\Explorer;
use UnexpectedValueException;

/**
 * Načítá ceny dopravy přes Nette Database Explorer a mapuje je na Money.
 *
 * Databázové ActiveRow objekty zůstávají uvnitř persistence vrstvy.
 */
final readonly class ShippingMethodPriceQueryService implements ShippingMethodPriceReader
{
    public function __construct(private Explorer $database) {}

    public function findPrice(int $shippingMethodId, MarketContext $marketContext): ShippingMethodPrice
    {
        if ($shippingMethodId < 1) {
            throw new InvalidArgumentException('ID způsobu dopravy musí být kladné.');
        }

        $currency = $marketContext->currency;
        $currencyRow = $this->database->table('currency')
            ->where('code', $currency->code)
            ->where('is_active', 1)
            ->fetch();

        if ($currencyRow === null) {
            throw new InvalidArgumentException('Měna není aktivní nebo není registrována v obchodním katalogu.');
        }

        $minorUnits = $this->readNonNegativeInteger($currencyRow->minor_units, 'currency.minor_units');
        if ($minorUnits !== $currency->minorUnits) {
            throw new InvalidArgumentException('Přesnost předané měny neodpovídá obchodnímu katalogu.');
        }

        $method = $this->database->table('shipping_method')
            ->where('id', $shippingMethodId)
            ->fetch();

        if ($method === null || !$this->readBoolean($method->is_active, 'shipping_method.is_active')) {
            throw new ShippingMethodUnavailableException();
        }

        $methodCode = $this->readString($method->code, 'shipping_method.code');
        $price = $this->database->table('shipping_method_price')
            ->where('shipping_method_id', $shippingMethodId)
            ->where('sales_market_id', $marketContext->marketId)
            ->where('currency', $currency->code)
            ->fetch();

        if ($price === null) {
            throw new ShippingPriceUnavailableException($shippingMethodId, $marketContext);
        }

        if (!is_string($price->currency) || $price->currency !== $currency->code) {
            throw new UnexpectedValueException('Cena dopravy obsahuje neočekávaný kód měny.');
        }

        $freeFromAmount = $price->free_from_minor === null
            ? null
            : new Money(
                $this->readNonNegativeInteger($price->free_from_minor, 'shipping_method_price.free_from_minor'),
                $currency,
            );

        return new ShippingMethodPrice(
            $shippingMethodId,
            $methodCode,
            $marketContext->marketId,
            new Money(
                $this->readNonNegativeInteger($price->amount_minor, 'shipping_method_price.amount_minor'),
                $currency,
            ),
            $this->readBoolean($price->tax_included, 'shipping_method_price.tax_included'),
            $freeFromAmount,
        );
    }

    private function readString(mixed $value, string $field): string
    {
        if (!is_string($value) || $value === '') {
            throw new UnexpectedValueException(sprintf('Databázové pole %s neobsahuje neprázdný text.', $field));
        }

        return $value;
    }

    /**
     * BIGINT se čte pouze jako PHP int nebo přesný celočíselný řetězec.
     * Float odmítáme, protože by mohl ztratit přesnost peněžní částky.
     */
    private function readNonNegativeInteger(mixed $value, string $field): int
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
                || (
                    strlen($normalized) === strlen($maxInteger)
                    && strcmp($normalized, $maxInteger) <= 0
                )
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
