<?php

declare(strict_types=1);

namespace App\\Modules\\Tax\\Infrastructure\\Persistence;

use App\\Modules\\Tax\\Api\\Dto\\TaxRegistrationOverview;
use App\\Modules\\Tax\\Api\\TaxRegistrationCatalogReader;
use App\\Modules\\Tax\\Api\\TaxRegistrationVerificationStatus;
use DateTimeImmutable;
use DateTimeInterface;
use Nette\\Database\\Explorer;
use UnexpectedValueException;

/** Čte pouze veřejná metadata; chráněné identifikační sloupce se do dotazu nezařazují. */
final readonly class TaxRegistrationCatalogQueryService implements TaxRegistrationCatalogReader
{
    public function __construct(private Explorer $database) {}

    public function findAll(): array
    {
        $rows = $this->database->table('tax_registration')
            ->select('public_id, scheme_code, issuing_country_code, valid_from, valid_to, verification_status, verified_at')
            ->order('scheme_code ASC, issuing_country_code ASC, public_id ASC')
            ->fetchAll();

        $registrations = [];
        foreach ($rows as $row) {
            $statusCode = $this->readString($row->verification_status, 'stav ověření');
            $status = TaxRegistrationVerificationStatus::tryFrom($statusCode);
            if ($status === null) {
                throw new UnexpectedValueException('Registrace obsahuje neznámý stav ověření.');
            }

            $registrations[] = new TaxRegistrationOverview(
                $this->readString($row->public_id, 'veřejné ID'),
                $this->readString($row->scheme_code, 'registrační schéma'),
                $this->readString($row->issuing_country_code, 'vydávající země'),
                $this->readDate($row->valid_from, 'začátek platnosti'),
                $row->valid_to === null ? null : $this->readDate($row->valid_to, 'konec platnosti'),
                $status,
                $row->verified_at === null ? null : $this->readDateTime($row->verified_at, 'čas ověření'),
            );
        }

        return $registrations;
    }

    private function readString(mixed $value, string $field): string
    {
        if (!is_string($value) || $value === '') {
            throw new UnexpectedValueException(sprintf('Registrace obsahuje neplatné pole %s.', $field));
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

        throw new UnexpectedValueException(sprintf('Registrace obsahuje neplatné pole %s.', $field));
    }

    private function readDateTime(mixed $value, string $field): DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        if (is_string($value)) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);
            if ($date !== false && $date->format('Y-m-d H:i:s') === $value) {
                return $date;
            }
        }

        throw new UnexpectedValueException(sprintf('Registrace obsahuje neplatné pole %s.', $field));
    }
}
