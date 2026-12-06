<?php

declare(strict_types=1);

namespace App\Modules\Market\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketCurrencyOption;
use App\Modules\Market\Api\MarketCurrencyOptionReader;
use Nette\Database\Explorer;
use UnexpectedValueException;

/** Čte pouze explicitní vazby aktivních trhů a aktivních měn. */
final readonly class MarketCurrencyOptionQueryService implements MarketCurrencyOptionReader
{
    public function __construct(private Explorer $database) {}

    public function findActiveOptions(): array
    {
        $rows = $this->database->table('sales_market_currency')
            ->select('sales_market.code AS market_code, sales_market.name AS market_name, currency.code AS currency_code, currency.minor_units, sales_market_currency.is_default')
            ->where('sales_market.is_active', 1)
            ->where('currency.is_active', 1)
            ->order('sales_market.sort_order, sales_market.code, sales_market_currency.is_default DESC, currency.code')
            ->fetchAll();

        $options = [];
        foreach ($rows as $row) {
            if (
                !is_string($row->market_code)
                || $row->market_code === ''
                || !is_string($row->market_name)
                || $row->market_name === ''
                || !is_string($row->currency_code)
                || preg_match('/\A[A-Z]{3}\z/', $row->currency_code) !== 1
            ) {
                throw new UnexpectedValueException('Konfigurace aktivního trhu obsahuje neplatný identifikátor.');
            }

            $minorUnits = $this->readNonNegativeInteger($row->minor_units);
            if ($minorUnits > 4) {
                throw new UnexpectedValueException('Měna aktivního trhu má nepodporovanou přesnost.');
            }

            $options[] = new MarketCurrencyOption(
                $row->market_code,
                $row->market_name,
                $row->currency_code,
                $minorUnits,
                $this->readBoolean($row->is_default),
            );
        }

        return $options;
    }

    private function readNonNegativeInteger(mixed $value): int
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

        throw new UnexpectedValueException('Přesnost měny není nezáporné celé číslo.');
    }

    private function readBoolean(mixed $value): bool
    {
        if ($value === true || $value === 1 || $value === '1') {
            return true;
        }

        if ($value === false || $value === 0 || $value === '0') {
            return false;
        }

        throw new UnexpectedValueException('Příznak výchozí měny není boolean.');
    }
}
