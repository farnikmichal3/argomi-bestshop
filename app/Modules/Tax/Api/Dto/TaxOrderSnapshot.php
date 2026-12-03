<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api\Dto;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use JsonException;
use OverflowException;

/**
 * Neměnný kontrakt daňového snapshotu hlavičky objednávky.
 *
 * Neřeší výpočet ani právní klasifikaci. Zachycuje již vyhodnocený výsledek
 * a jeho komponenty pro bezpečné předání do budoucí orchestrace Orders.
 */
final readonly class TaxOrderSnapshot
{
    /**
     * @param array<string, mixed> $contextSnapshot
     * @param array<string, mixed> $resolutionSnapshot
     * @param list<TaxOrderSnapshotComponent> $components
     */
    public function __construct(
        public int $snapshotVersion,
        public string $marketCode,
        public string $currencyCode,
        public array $contextSnapshot,
        public array $resolutionSnapshot,
        public array $components,
        public int $taxTotalMinor,
        public DateTimeImmutable $createdAt,
    ) {
        if ($snapshotVersion < 1 || $snapshotVersion > 65535) {
            throw new InvalidArgumentException('Verze daňového snapshotu je mimo rozsah SMALLINT UNSIGNED.');
        }

        if (preg_match('/\A[A-Z0-9][A-Z0-9_-]{0,31}\z/', $marketCode) !== 1) {
            throw new InvalidArgumentException('Kód prodejního trhu nemá platný formát.');
        }

        if (preg_match('/\A[A-Z]{3}\z/', $currencyCode) !== 1) {
            throw new InvalidArgumentException('Měna snapshotu musí být třípísmenný ISO kód.');
        }

        if ($contextSnapshot === [] || $resolutionSnapshot === [] || array_is_list($contextSnapshot) || array_is_list($resolutionSnapshot)) {
            throw new InvalidArgumentException('Snapshot musí obsahovat vstupní kontext i výsledek rozhodnutí.');
        }

        self::assertSafeSnapshotValue($contextSnapshot);
        self::assertSafeSnapshotValue($resolutionSnapshot);

        if ($components === []) {
            throw new InvalidArgumentException('Kompletní daňový snapshot musí obsahovat alespoň jednu komponentu.');
        }

        $sum = 0;
        $componentKeys = [];

        foreach ($components as $component) {
            if (!$component instanceof TaxOrderSnapshotComponent) {
                throw new InvalidArgumentException('Snapshot obsahuje neplatný typ daňové komponenty.');
            }

            $sourceType = $component->sourceType;
            $sourceId = $component->sourceId;
            $componentKey = $sourceType . ':' . $sourceId . ':' . $component->componentNo;

            if (isset($componentKeys[$componentKey])) {
                throw new InvalidArgumentException('Číslo daňové komponenty se v rámci stejného zdroje nesmí opakovat.');
            }

            $componentKeys[$componentKey] = true;

            if (
                ($component->taxMinor > 0 && $sum > PHP_INT_MAX - $component->taxMinor)
                || ($component->taxMinor < 0 && $sum < PHP_INT_MIN - $component->taxMinor)
            ) {
                throw new OverflowException('Součet daně komponent překračuje rozsah integeru.');
            }

            $sum += $component->taxMinor;
        }

        if ($sum !== $taxTotalMinor) {
            throw new InvalidArgumentException('Součet daně komponent musí odpovídat dani objednávky.');
        }
    }

    /**
     * Vrátí deterministický JSON pro auditní hash.
     *
     * @throws JsonException
     */
    public function toCanonicalJson(): string
    {
        return json_encode(
            self::canonicalize($this->toSnapshotArray()),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }

    /** Vrátí binární SHA-256 vhodný pro sloupec BINARY(32). */
    public function hash(): string
    {
        return hash('sha256', $this->toCanonicalJson(), true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toSnapshotArray(): array
    {
        $components = $this->components;
        usort(
            $components,
            static function (TaxOrderSnapshotComponent $left, TaxOrderSnapshotComponent $right): int {
                return [$left->sourceType, $left->sourceId, $left->componentNo]
                    <=> [$right->sourceType, $right->sourceId, $right->componentNo];
            },
        );

        return [
            'snapshot_version' => $this->snapshotVersion,
            'market_code' => $this->marketCode,
            'currency_code' => $this->currencyCode,
            'context' => $this->contextSnapshot,
            'resolution' => $this->resolutionSnapshot,
            'tax_total_minor' => $this->taxTotalMinor,
            'created_at_utc' => $this->createdAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'components' => array_map(
                static fn (TaxOrderSnapshotComponent $component): array => $component->toSnapshotArray(),
                $components,
            ),
        ];
    }

    /**
     * Omezí snapshot na JSON skaláry a pole; zakáže floaty, objekty a plaintext
     * daňových identifikátorů. Seznam citlivých klíčů odpovídá Tax security návrhu.
     *
     * @param array<array-key, mixed> $value
     */
    private static function assertSafeSnapshotValue(array $value): void
    {
        foreach ($value as $key => $item) {
            if (is_string($key)) {
                $normalizedKey = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $key));
                if (
                    in_array($normalizedKey, ['vatnumber', 'vatid', 'taxid', 'taxidentifier', 'tin', 'registrationnumber', 'eori', 'eorinumber'], true)
                    || str_ends_with($normalizedKey, 'vatnumber')
                    || str_ends_with($normalizedKey, 'vatid')
                    || str_ends_with($normalizedKey, 'taxid')
                    || str_ends_with($normalizedKey, 'taxidentifier')
                    || str_ends_with($normalizedKey, 'tin')
                    || str_ends_with($normalizedKey, 'registrationnumber')
                    || str_ends_with($normalizedKey, 'eori')
                ) {
                    throw new InvalidArgumentException('Daňový snapshot nesmí obsahovat plaintext identifikátoru.');
                }
            }

            if (is_array($item)) {
                self::assertSafeSnapshotValue($item);
                continue;
            }

            if (!is_string($item) && !is_int($item) && !is_bool($item) && $item !== null) {
                throw new InvalidArgumentException('Daňový snapshot smí obsahovat pouze JSON skaláry a pole bez desetinných floatů.');
            }
        }
    }

    /**
     * Rekurzivně seřadí asociativní klíče, ale zachová pořadí seznamů.
     *
     * @param array<array-key, mixed> $value
     * @return array<array-key, mixed>
     */
    private static function canonicalize(array $value): array
    {
        if (array_is_list($value)) {
            return array_map(
                static fn (mixed $item): mixed => is_array($item) ? self::canonicalize($item) : $item,
                $value,
            );
        }

        ksort($value, SORT_STRING);

        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = self::canonicalize($item);
            }
        }

        return $value;
    }
}
