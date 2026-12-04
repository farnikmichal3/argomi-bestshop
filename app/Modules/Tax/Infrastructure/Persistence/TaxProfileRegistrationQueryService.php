<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use App\Modules\Tax\Api\Dto\TaxProfileRegistration;
use App\Modules\Tax\Api\TaxProfileRegistrationReader;
use App\Modules\Tax\Api\TaxRegistrationUsage;
use App\Modules\Tax\Api\TaxRegistrationVerificationStatus;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use Nette\Database\Explorer;
use UnexpectedValueException;

/** Čte pouze bezpečná metadata v deterministickém pořadí; ActiveRow ani chráněná pole neopouštějí persistence vrstvu. */
final readonly class TaxProfileRegistrationQueryService implements TaxProfileRegistrationReader
{
    public function __construct(private Explorer $database) {}

    public function findForProfileVersion(int $profileVersionId): array
    {
        if ($profileVersionId < 1) {
            throw new InvalidArgumentException('ID verze daňového profilu musí být kladné.');
        }

        $assignments = $this->database->table('tax_profile_version_registration')
            ->where('tax_profile_version_id', $profileVersionId)
            ->order('usage_code ASC, tax_registration_id ASC')
            ->fetchAll();

        $registrations = [];
        foreach ($assignments as $assignment) {
            $registration = $assignment->ref('tax_registration', 'tax_registration_id');
            if ($registration === null) {
                throw new UnexpectedValueException('Přiřazení daňového profilu odkazuje na neexistující registraci.');
            }

            $usageCode = $this->readString($assignment->usage_code, 'účel registrace');
            $usage = TaxRegistrationUsage::tryFrom($usageCode);
            if ($usage === null) {
                throw new UnexpectedValueException('Přiřazení registrace obsahuje neznámý účel.');
            }

            $statusCode = $this->readString($registration->verification_status, 'stav ověření');
            $status = TaxRegistrationVerificationStatus::tryFrom($statusCode);
            if ($status === null) {
                throw new UnexpectedValueException('Registrace obsahuje neznámý stav ověření.');
            }

            $registrations[] = new TaxProfileRegistration(
                $this->readString($registration->public_id, 'veřejné ID registrace'),
                $this->readString($registration->scheme_code, 'registrační schéma'),
                $this->readString($registration->issuing_country_code, 'vydávající země'),
                $usage,
                $this->readDate($registration->valid_from, 'začátek platnosti'),
                $registration->valid_to === null ? null : $this->readDate($registration->valid_to, 'konec platnosti'),
                $status,
                $registration->verified_at === null ? null : $this->readDateTime($registration->verified_at, 'čas ověření'),
            );
        }

        usort(
            $registrations,
            static fn (TaxProfileRegistration $left, TaxProfileRegistration $right): int => [
                $left->usage->value,
                $left->registrationPublicId,
            ] <=> [
                $right->usage->value,
                $right->registrationPublicId,
            ],
        );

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
