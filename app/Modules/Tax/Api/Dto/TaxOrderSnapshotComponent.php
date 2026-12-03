<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use DateTimeImmutable;
use InvalidArgumentException;
use OverflowException;

/**
 * Neměnný daňový rozpad jednoho zdroje obchodního dokladu.
 *
 * Typ zdroje je záměrně obecný; Tax nezná databázové entity ani namespace Orders.
 */
final readonly class TaxOrderSnapshotComponent
{
    public const SOURCE_TYPES = ['ITEM', 'ADJUSTMENT'];

    public const SUPPLY_ROLES = [
        'MAIN_SUPPLY',
        'ANCILLARY_TO_MAIN',
        'COMPOSITE_COMPONENT',
        'INDEPENDENT_SUPPLY',
    ];

    public function __construct(
        public int $componentNo,
        public string $sourceType,
        public int $sourceId,
        public string $supplyGroupKey,
        public string $supplyRole,
        public string $jurisdictionCode,
        public string $taxRegimeCode,
        public string $taxTreatmentCode,
        public string $taxClassCode,
        public ?string $profileCode,
        public ?int $profileVersion,
        public string $ruleCode,
        public DateTimeImmutable $taxPointDate,
        public int $rateBasisPoints,
        public bool $taxIncluded,
        public int $taxableNetMinor,
        public int $taxMinor,
        public int $grossMinor,
    ) {
        if ($componentNo < 1 || $componentNo > 65535) {
            throw new InvalidArgumentException('Číslo daňové komponenty je mimo rozsah SMALLINT UNSIGNED.');
        }

        if (!in_array($sourceType, self::SOURCE_TYPES, true) || $sourceId < 1) {
            throw new InvalidArgumentException('Daňová komponenta vyžaduje právě jeden podporovaný typ zdroje a kladné ID.');
        }

        if (preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/', $supplyGroupKey) !== 1) {
            throw new InvalidArgumentException('Klíč skupiny plnění musí být kanonický 26znakový ULID.');
        }

        if (!in_array($supplyRole, self::SUPPLY_ROLES, true)) {
            throw new InvalidArgumentException('Neznámá role daňové komponenty.');
        }

        if (preg_match('/\A[A-Z]{2}\z/', $jurisdictionCode) !== 1) {
            throw new InvalidArgumentException('Jurisdikce musí být dvoupísmenný ISO kód země.');
        }

        foreach ([
            [$taxRegimeCode, 40],
            [$taxTreatmentCode, 40],
            [$taxClassCode, 64],
            [$ruleCode, 64],
        ] as [$code, $maxLength]) {
            if (preg_match('/\A[A-Z0-9][A-Z0-9_.-]{0,' . ($maxLength - 1) . '}\z/', $code) !== 1) {
                throw new InvalidArgumentException('Daňové kódy musí být neprázdné stabilní identifikátory v povolené délce.');
            }
        }

        if (($profileCode === null) !== ($profileVersion === null)) {
            throw new InvalidArgumentException('Kód a verze daňového profilu musí být uvedeny společně.');
        }

        if ($profileCode !== null && preg_match('/\A[A-Z0-9][A-Z0-9_.-]{0,63}\z/', $profileCode) !== 1) {
            throw new InvalidArgumentException('Kód daňového profilu nemá platný formát.');
        }

        if ($profileVersion !== null && $profileVersion < 1) {
            throw new InvalidArgumentException('Verze daňového profilu musí být kladná.');
        }

        if ($rateBasisPoints < 0) {
            throw new InvalidArgumentException('Daňová sazba nesmí být záporná.');
        }

        // Ověříme i kalendářní datum, nikoli pouze typ DateTimeImmutable.
        $date = $taxPointDate->format('Y-m-d');
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('TaxPoint musí obsahovat platné kalendářní datum.');
        }

        // Před sčítáním ohlídáme přetečení PHP integeru.
        if (
            ($taxMinor > 0 && $taxableNetMinor > PHP_INT_MAX - $taxMinor)
            || ($taxMinor < 0 && $taxableNetMinor < PHP_INT_MIN - $taxMinor)
        ) {
            throw new OverflowException('Součet netto a daně překračuje rozsah integeru.');
        }

        if ($taxableNetMinor + $taxMinor !== $grossMinor) {
            throw new InvalidArgumentException('Hrubá částka musí odpovídat součtu netto a daně.');
        }
    }

    /**
     * Vrátí stabilní skalární reprezentaci vhodnou pro snapshot a hash.
     *
     * @return array<string, int|string|bool|null>
     */
    public function toSnapshotArray(): array
    {
        return [
            'component_no' => $this->componentNo,
            'source_type' => $this->sourceType,
            'source_id' => $this->sourceId,
            'supply_group_key' => $this->supplyGroupKey,
            'supply_role' => $this->supplyRole,
            'jurisdiction_code' => $this->jurisdictionCode,
            'tax_regime_code' => $this->taxRegimeCode,
            'tax_treatment_code' => $this->taxTreatmentCode,
            'tax_class_code' => $this->taxClassCode,
            'profile_code' => $this->profileCode,
            'profile_version' => $this->profileVersion,
            'rule_code' => $this->ruleCode,
            'tax_point_date' => $this->taxPointDate->format('Y-m-d'),
            'rate_basis_points' => $this->rateBasisPoints,
            'tax_included' => $this->taxIncluded,
            'taxable_net_minor' => $this->taxableNetMinor,
            'tax_minor' => $this->taxMinor,
            'gross_minor' => $this->grossMinor,
        ];
    }
}
