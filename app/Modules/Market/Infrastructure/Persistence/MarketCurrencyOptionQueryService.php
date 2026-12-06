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
        $markets = $this->database->table('sales_market')
            ->where('is_active', 1)
            ->order('sort_order, code')
            ->fetchAll();

        $activeCurrencies = [];
        foreach ($this->database->table('currency')->where('is_active', 1)->fetchAll() as $currency) {
            if (!is_string($currency->code) || preg_match('/\A[A-Z]{3}\z/', $currency->code) !== 1) {
                throw new UnexpectedValueException('Globální katalog obsahuje neplatný kód měny.');
            }

            $activeCurrencies[$currency->code] = $this->readNonNegativeInteger($currency->minor_units);
        }

        $options = [];
        foreach ($markets as $market) {
            $marketId = $this->readPositiveInteger($market->id);
            if (
                !is_string($market->code)
                || $market->code === ''
                || !is_string($market->name)
                || $market->name === ''
            ) {
                throw new UnexpectedValueException('Konfigurace aktivního trhu obsahuje neplatný identifikátor.');
            }

            $currencyLinks = $this->database->table('sales_market_currency')
                ->where('sales_market_id', $marketId)
                ->order('is_default DESC, currency_code')
                ->fetchAll();

            foreach ($currencyLinks as $link) {
                if (!is_string($link->currency_code)) {
                    throw new UnexpectedValueException('Vazba trhu obsahuje neplatný kód měny.');
                }

                $minorUnits = $activeCurrencies[$link->currency_code] ?? null;
                if ($minorUnits === null) {
                    continue;
                }

                if ($minorUnits > 4) {
                    throw new UnexpectedValueException('Měna aktivního trhu má nepodporovanou přesnost.');
                }

                $options[] = new MarketCurrencyOption(
                    $market->code,
                    $market->name,
                    $link->currency_code,
                    $minorUnits,
                    $this->readBoolean($link->is_default),
                );
            }
        }

        return $options;
    }

    private function readPositiveInteger(mixed $value): int
    {
        $integer = $this->readNonNegativeInteger($value);
        if ($integer < 1) {
            throw new UnexpectedValueException('ID aktivního trhu musí být kladné celé číslo.');
        }

        return $integer;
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

        throw new UnexpectedValueException('Databázová hodnota není nezáporné celé číslo.');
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
