<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Calculation;

use App\Modules\Tax\Api\Dto\RoundedTaxCalculation;
use App\Modules\Tax\Api\Dto\TaxAmount;
use App\Modules\Tax\Api\Dto\TaxCalculation;
use App\Modules\Tax\Api\Dto\TaxRate;
use App\Modules\Tax\Api\TaxCalculator;
use App\Shared\Domain\Money\Money;
use OverflowException;

/**
 * Přesná i zaokrouhlená aritmetika DPH bez použití float.
 */
final readonly class TaxCalculatorService implements TaxCalculator
{
    private const int BASIS_POINT_DENOMINATOR = 10_000;

    public function calculateFromNet(Money $net, TaxRate $rate): TaxCalculation
    {
        $basisPoints = $rate->rate->toBasisPoints();
        $grossFactor = $this->checkedAdd(self::BASIS_POINT_DENOMINATOR, $basisPoints);

        $netAmount = new TaxAmount($net->minorAmount, 1, $net->currency);
        $taxAmount = new TaxAmount(
            $this->checkedMultiply($net->minorAmount, $basisPoints),
            self::BASIS_POINT_DENOMINATOR,
            $net->currency,
        );
        $grossAmount = new TaxAmount(
            $this->checkedMultiply($net->minorAmount, $grossFactor),
            self::BASIS_POINT_DENOMINATOR,
            $net->currency,
        );

        return new TaxCalculation($netAmount, $taxAmount, $grossAmount);
    }

    public function calculateFromGross(Money $gross, TaxRate $rate): TaxCalculation
    {
        $basisPoints = $rate->rate->toBasisPoints();
        $grossFactor = $this->checkedAdd(self::BASIS_POINT_DENOMINATOR, $basisPoints);

        $netAmount = new TaxAmount(
            $this->checkedMultiply($gross->minorAmount, self::BASIS_POINT_DENOMINATOR),
            $grossFactor,
            $gross->currency,
        );
        $taxAmount = new TaxAmount(
            $this->checkedMultiply($gross->minorAmount, $basisPoints),
            $grossFactor,
            $gross->currency,
        );
        $grossAmount = new TaxAmount($gross->minorAmount, 1, $gross->currency);

        return new TaxCalculation($netAmount, $taxAmount, $grossAmount);
    }

    public function calculateRoundedFromNet(Money $net, TaxRate $rate): RoundedTaxCalculation
    {
        $exact = $this->calculateFromNet($net, $rate);
        $tax = $exact->tax->toMoneyRounded();

        // Při výpočtu z ceny bez DPH nesmíme měnit zadaný základ.
        return new RoundedTaxCalculation($net, $tax, $net->add($tax));
    }

    public function calculateRoundedFromGross(Money $gross, TaxRate $rate): RoundedTaxCalculation
    {
        $exact = $this->calculateFromGross($gross, $rate);
        $tax = $exact->tax->toMoneyRounded();

        // Při výpočtu z ceny včetně DPH nesmíme měnit zadanou celkovou cenu.
        return new RoundedTaxCalculation($gross->subtract($tax), $tax, $gross);
    }

    private function checkedAdd(int $left, int $right): int
    {
        if ($right > 0 && $left > PHP_INT_MAX - $right) {
            throw new OverflowException('Výpočet daňového koeficientu překročil rozsah integeru.');
        }

        return $left + $right;
    }

    private function checkedMultiply(int $left, int $right): int
    {
        if (
            ($left > 0 && $right > 0 && $left > intdiv(PHP_INT_MAX, $right))
            || ($left > 0 && $right < 0 && $right < intdiv(PHP_INT_MIN, $left))
            || ($left < 0 && $right > 0 && $left < intdiv(PHP_INT_MIN, $right))
            || ($left < 0 && $right < 0 && $left < intdiv(PHP_INT_MAX, $right))
        ) {
            throw new OverflowException('Výpočet DPH překročil rozsah integeru.');
        }

        return $left * $right;
    }
}
