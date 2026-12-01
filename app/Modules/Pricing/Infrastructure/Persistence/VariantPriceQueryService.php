<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Infrastructure\Persistence;

use App\Modules\Pricing\Api\Dto\VariantPrice;
use App\Modules\Pricing\Api\VariantPriceReader;
use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\Money;
use InvalidArgumentException;
use Nette\Database\Explorer;
use UnexpectedValueException;

/**
 * Načítá ceny variant přes Nette Database Explorer a mapuje je na Money.
 *
 * Databázové ActiveRow objekty zůstávají uvnitř persistence vrstvy.
 */
final readonly class VariantPriceQueryService implements VariantPriceReader
{
    public function __construct(private Explorer $database) {}

    public function findPrice(int $productVariantId, Currency $currency): ?VariantPrice
    {
        if ($productVariantId < 1) {
            throw new InvalidArgumentException('ID varianty musí být kladné.');
        }

        // Currency VO ověřuje formát, ale autoritativní přesnost určuje katalog měn.
        $currencyRow = $this->database->table('currency')
            ->where('code', $currency->code)
            ->fetch();

        if ($currencyRow === null) {
            throw new InvalidArgumentException('Měna není registrována v obchodním katalogu.');
        }

        $minorUnits = $this->readNonNegativeInteger($currencyRow->minor_units, 'currency.minor_units');
        if ($minorUnits !== $currency->minorUnits) {
            throw new InvalidArgumentException('Přesnost předané měny neodpovídá obchodnímu katalogu.');
        }

        $row = $this->database->table('variant_price')
            ->where('product_variant_id', $productVariantId)
            ->where('currency', $currency->code)
            ->fetch();

        if ($row === null) {
            return null;
        }

        if (!is_string($row->currency) || $row->currency !== $currency->code) {
            throw new UnexpectedValueException('Cena varianty obsahuje neočekávaný kód měny.');
        }

        return new VariantPrice(
            $productVariantId,
            new Money(
                $this->readNonNegativeInteger($row->amount_minor, 'variant_price.amount_minor'),
                $currency,
            ),
            $this->readBoolean($row->tax_included),
        );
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

    private function readBoolean(mixed $value): bool
    {
        if ($value === true || $value === 1 || $value === '1') {
            return true;
        }

        if ($value === false || $value === 0 || $value === '0') {
            return false;
        }

        throw new UnexpectedValueException('Cena varianty obsahuje neplatný příznak tax_included.');
    }
}
