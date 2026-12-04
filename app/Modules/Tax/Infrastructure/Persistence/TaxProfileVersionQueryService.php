<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfileVersion;
use App\Modules\Tax\Api\TaxProfileVersionReader;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use Nette\Database\Explorer;
use UnexpectedValueException;

/** Načítá účinnou verzi profilu; koncepty a interní DB ID zůstávají uvnitř Tax. */
final readonly class TaxProfileVersionQueryService implements TaxProfileVersionReader
{
    public function __construct(private Explorer $database) {}

    public function findEffective(
        MarketContext $marketContext,
        string $scenarioCode,
        DateTimeImmutable $effectiveDate,
    ): ?TaxProfileVersion {
        if (preg_match('/\A[A-Z][A-Z0-9_]{0,63}\z/', $scenarioCode) !== 1) {
            throw new InvalidArgumentException('Kód daňového scénáře nemá platný formát.');
        }

        $profiles = $this->database->table('tax_profile')
            ->where('sales_market_id', $marketContext->marketId)
            ->where('scenario_code', $scenarioCode)
            ->fetchAll();

        if (count($profiles) > 1) {
            throw new UnexpectedValueException('Daňový profil pro trh a scénář není jednoznačný.');
        }

        if ($profiles === []) {
            return null;
        }

        $profile = array_values($profiles)[0];
        $versions = $this->database->table('tax_profile_version')
            ->where('tax_profile_id', $profile->id)
            ->where('status', 'PUBLISHED')
            ->order('effective_from ASC')
            ->fetchAll();

        $targetDay = $effectiveDate->format('Y-m-d');
        $selected = null;
        $nextEffectiveFrom = null;

        foreach ($versions as $version) {
            $versionDate = $this->readDate($version->effective_from);
            $versionDay = $versionDate->format('Y-m-d');

            if ($versionDay <= $targetDay) {
                $selected = $version;
                continue;
            }

            $nextEffectiveFrom = $versionDate;
            break;
        }

        if ($selected === null || !(bool) $selected->is_enabled) {
            return null;
        }

        $effectiveFrom = $this->readDate($selected->effective_from);
        $effectiveTo = $nextEffectiveFrom?->modify('-1 day');

        return new TaxProfileVersion(
            $this->readString($profile->code, 'kód profilu'),
            $this->readString($profile->scenario_code, 'kód scénáře'),
            $this->readPositiveInt($selected->version_no, 'číslo verze'),
            $effectiveFrom,
            $effectiveTo,
        );
    }

    private function readString(mixed $value, string $field): string
    {
        if (!is_string($value) || $value === '') {
            throw new UnexpectedValueException(sprintf('Daňový profil obsahuje neplatné pole %s.', $field));
        }

        return $value;
    }

    private function readPositiveInt(mixed $value, string $field): int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }

        throw new UnexpectedValueException(sprintf('Daňový profil obsahuje neplatné pole %s.', $field));
    }

    private function readDate(mixed $value): DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value)->setTime(0, 0);
        }

        if (is_string($value)) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if ($date !== false && $date->format('Y-m-d') === $value) {
                return $date;
            }
        }

        throw new UnexpectedValueException('Verze daňového profilu obsahuje neplatné datum účinnosti.');
    }
}
