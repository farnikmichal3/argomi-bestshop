<?php

declare(strict_types=1);

namespace App\\Modules\\Tax\\Api\\Dto;

use App\\Shared\\Domain\\Money\\Currency;
use InvalidArgumentException;

/**
 * Přesná peněžní hodnota vyjádřená zlomkem minor units.
 *
 * Částka je numerator / denominator nejmenších jednotek měny.
 * Záměrně se nepřevádí na Money, protože to by vyžadovalo zaokrouhlení.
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
