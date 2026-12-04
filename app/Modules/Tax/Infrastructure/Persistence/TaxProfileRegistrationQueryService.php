<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketContext;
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

    public function findForProfileVersion(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
    ): array {
        if (preg_match('/\\A[A-Za-z0-9][A-Za-z0-9_.-]{0,63}\\z/', $profileCode) !== 1) {
            throw new InvalidArgumentException('Kód daňového profilu nemá platný formát.');
        }

        if ($versionNo < 1) {
            throw new InvalidArgumentException('Číslo verze daňového profilu musí být kladné.');
        }

        $profiles = $this->database->table('tax_profile')
            ->where('sales_market_id', $marketContext->marketId)
            ->where('code', $profileCode)
            ->fetchAll();

        if (count($profiles) > 1) {
            throw new UnexpectedValueException('Kód daňového profilu není v rámci trhu jednoznačný.');
        }

        if ($profiles === []) {
            return [];
        }

        $profile = array_values($profiles)[0];
        $versions = $this->database->table('tax_profile_version')
            ->where('tax_profile_id', $profile->id)
            ->where('version_no', $versionNo)
            ->fetchAll();

        if (count($versions) > 1) {
            throw new UnexpectedValueException('Číslo verze daňového profilu není jednoznačné.');
        }

        if ($versions === []) {
            return [];
        }

        $version = array_values($versions)[0];
        $assignments = $this->database->table('tax_profile_version_registration')
            ->where('tax_profile_version_id', $version->id)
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
            static fn(TaxProfileRegistration $left, TaxProfileRegistration $right): int => [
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
