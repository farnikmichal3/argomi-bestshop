<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfileOverview;
use App\Modules\Tax\Api\Dto\TaxProfileVersionOverview;
use App\Modules\Tax\Api\TaxProfileOverviewReader;
use DateTimeImmutable;
use DateTimeInterface;
use Nette\Database\Explorer;
use UnexpectedValueException;

/** Načítá bezpečný přehled profilů; ActiveRow a interní ID zůstávají uvnitř Tax. */
final readonly class TaxProfileOverviewQueryService implements TaxProfileOverviewReader
{
    public function __construct(private Explorer $database) {}

    public function findForMarket(MarketContext $marketContext): array
    {
        $profiles = $this->database->table('tax_profile')
            ->where('sales_market_id', $marketContext->marketId)
            ->order('code ASC')
            ->fetchAll();

        $result = [];
        foreach ($profiles as $profile) {
            $versions = $this->database->table('tax_profile_version')
                ->where('tax_profile_id', $profile->id)
                ->order('version_no DESC')
                ->fetchAll();

            $versionOverviews = [];
            foreach ($versions as $version) {
                $status = $this->readString($version->status, 'stav verze');
                $versionOverviews[] = new TaxProfileVersionOverview(
                    $this->readPositiveInt($version->version_no, 'číslo verze'),
                    $status,
                    (bool) $version->is_enabled,
                    $version->effective_from === null ? null : $this->readDate($version->effective_from, 'datum účinnosti'),
                    $version->change_reason === null ? null : $this->readString($version->change_reason, 'důvod změny'),
                    $version->published_at === null ? null : $this->readDateTime($version->published_at, 'čas publikování'),
                );
            }

            $result[] = new TaxProfileOverview(
                $this->readString($profile->code, 'kód profilu'),
                $this->readString($profile->scenario_code, 'kód scénáře'),
                $this->readString($profile->name, 'název profilu'),
                $versionOverviews,
            );
        }

        return $result;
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

    private function readDate(mixed $value, string $field): DateTimeImmutable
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

        throw new UnexpectedValueException(sprintf('Daňový profil obsahuje neplatné pole %s.', $field));
    }

    private function readDateTime(mixed $value, string $field): DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        if (is_string($value)) {
            try {
                return new DateTimeImmutable($value);
            } catch (\Exception) {
                // Neplatná hodnota se níže převede na doménovou chybu.
            }
        }

        throw new UnexpectedValueException(sprintf('Daňový profil obsahuje neplatné pole %s.', $field));
    }
}
