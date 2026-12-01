<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use App\Shared\Domain\Money\Currency;
use App\Shared\Domain\Money\Money;
use InvalidArgumentException;
use OverflowException;

/**
 * Přesná peněžní hodnota vyjádřená zlomkem minor units.
 *
 * Částka je numerator / denominator nejmenších jednotek měny.
 */
final readonly class TaxAmount
{
    public int $numerator;
    public int $denominator;

    public function __construct(
        int $numerator,
        int $denominator,
        public Currency $currency,
    ) {
        if ($denominator < 1) {
            throw new InvalidArgumentException('Jmenovatel přesné daňové částky musí být kladný.');
        }

        $divisor = self::greatestCommonDivisor($numerator, $denominator);
        $this->numerator = intdiv($numerator, $divisor);
        $this->denominator = intdiv($denominator, $divisor);
    }

    /**
     * Převede přesný zlomek na Money komerčním zaokrouhlením od nuly.
     *
     * Zaokrouhluje se na celé minor units, tedy na nejmenší peněžní jednotku
     * určenou přesností měny. Float ani desetinná aritmetika se nepoužije.
     */
    public function toMoneyRounded(): Money
    {
        $whole = intdiv($this->numerator, $this->denominator);
        $remainder = $this->numerator % $this->denominator;
        $absoluteRemainder = $remainder < 0 ? -$remainder : $remainder;
        $halfThreshold = intdiv($this->denominator, 2) + ($this->denominator % 2);

        if ($absoluteRemainder >= $halfThreshold) {
            if (
                ($this->numerator > 0 && $whole === PHP_INT_MAX)
                || ($this->numerator < 0 && $whole === PHP_INT_MIN)
            ) {
                throw new OverflowException('Zaokrouhlení daňové částky překročilo rozsah integeru.');
            }

            $whole += $this->numerator < 0 ? -1 : 1;
        }

        return new Money($whole, $this->currency);
    }

    private static function greatestCommonDivisor(int $numerator, int $denominator): int
    {
        $remainder = $numerator % $denominator;
        $left = $denominator;
        $right = $remainder < 0 ? -$remainder : $remainder;

        while ($right !== 0) {
            $next = $left % $right;
            $left = $right;
            $right = $next;
        }

        return $left;
    }
}
