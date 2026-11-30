<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use App\Modules\Tax\Api\Dto\TaxRate;
use App\Modules\Tax\Api\TaxRateReader;
use App\Shared\Domain\Percentage\Percentage;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use Nette\Database\Explorer;
use UnexpectedValueException;

final readonly class TaxRateQueryService implements TaxRateReader
{
    public function __construct(private Explorer $database) {}

    public function findEffectiveRate(
        int $taxClassId,
        string $countryCode,
        DateTimeImmutable $date,
    ): ?TaxRate {
        if ($taxClassId < 1) {
            throw new InvalidArgumentException('ID daňové třídy musí být kladné.');
        }

        if (preg_match('/\A[A-Z]{2}\z/', $countryCode) !== 1) {
            throw new InvalidArgumentException('Kód země musí být dvoupísmenný ISO kód ve velkých písmenech.');
        }

        $day = $date->format('Y-m-d');
        $rows = $this->database->table('tax_rate')
            ->where('tax_class_id', $taxClassId)
            ->where('country_code', $countryCode)
            ->where('valid_from <= ?', $day)
            ->where('(valid_to IS NULL OR valid_to >= ?)', $day)
            ->order('valid_from DESC')
            ->fetchAll();

        if (count($rows) > 1) {
            throw new UnexpectedValueException(sprintf(
                'Pro daňovou třídu %d, zemi %s a den %s existuje více platných sazeb.',
                $taxClassId,
                $countryCode,
                $day,
            ));
        }

        if ($rows === []) {
            return null;
        }

        // Nette Selection může vracet fetchAll() s klíči podle primárního klíče.
        // Proto nesmíme předpokládat, že první řádek má index 0.
        $row = array_values($rows)[0];

        return new TaxRate(
            $this->readInteger($row->getPrimary(), 'ID sazby'),
            $this->readInteger($row->tax_class_id, 'ID daňové třídy'),
            $this->readString($row->country_code, 'kód země'),
            Percentage::fromBasisPoints($this->readInteger($row->rate_bp, 'sazba v bazických bodech')),
            $this->readDate($row->valid_from, 'začátek platnosti'),
            $row->valid_to === null ? null : $this->readDate($row->valid_to, 'konec platnosti'),
        );
    }

    private function readInteger(mixed $value, string $field): int
    {
        if (is_string($value)) {
            $value = trim($value);

            if ($value !== '' && preg_match('/\\A\\d+\\z/', $value) === 1) {
                // MySQL/PDO může BIGINT vracet jako řetězec; normalizujeme i úvodní nuly.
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
        } elseif (is_int($value)) {
            return $value;
        } elseif (
            is_float($value)
            && is_finite($value)
            && floor($value) === $value
            && $value >= 0
            && $value <= PHP_INT_MAX
        ) {
            // Některé PDO konfigurace vrací celočíselné SQL hodnoty jako float.
            return (int) $value;
        }

        throw new UnexpectedValueException(sprintf(
            'Daňová sazba obsahuje neplatné pole %s (typ: %s).',
            $field,
            get_debug_type($value),
        ));
    }
    private function readString(mixed $value, string $field): string
    {
        if (!is_string($value)) {
            throw new UnexpectedValueException(sprintf('Daňová sazba obsahuje neplatné pole %s.', $field));
        }

        return $value;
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

        throw new UnexpectedValueException(sprintf('Daňová sazba obsahuje neplatné pole %s.', $field));
    }
}
