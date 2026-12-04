<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfilePublicationValidation;
use App\Modules\Tax\Api\TaxProfilePublicationValidator;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use Nette\Database\Explorer;
use UnexpectedValueException;

/**
 * Fail-closed validační brána konceptu. Neodvozuje právní požadavky ze scénáře:
 * dokud neexistuje typovaný katalog pravidel, aktivní profil nelze publikovat.
 */
final readonly class TaxProfilePublicationValidationService implements TaxProfilePublicationValidator
{
    public function __construct(private Explorer $database) {}

    public function validateDraft(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
    ): TaxProfilePublicationValidation {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]{0,63}\z/', $profileCode) !== 1) {
            throw new InvalidArgumentException('Kód daňového profilu nemá platný formát.');
        }

        if ($versionNo < 1) {
            throw new InvalidArgumentException('Číslo verze daňového profilu musí být kladné.');
        }

        $issues = [];
        $profile = $this->database->table('tax_profile')
            ->where('sales_market_id', $marketContext->marketId)
            ->where('code', $profileCode)
            ->fetch();

        if ($profile === null) {
            return new TaxProfilePublicationValidation($profileCode, $versionNo, ['PROFILE_NOT_FOUND']);
        }

        $version = $this->database->table('tax_profile_version')
            ->where('tax_profile_id', $profile->id)
            ->where('version_no', $versionNo)
            ->fetch();

        if ($version === null) {
            return new TaxProfilePublicationValidation($profileCode, $versionNo, ['VERSION_NOT_FOUND']);
        }

        if ($version->status !== 'DRAFT') {
            return new TaxProfilePublicationValidation($profileCode, $versionNo, ['VERSION_NOT_DRAFT']);
        }

        $effectiveFrom = $version->effective_from === null
            ? null
            : $this->readDate($version->effective_from);

        if ($effectiveFrom === null) {
            $issues[] = 'EFFECTIVE_DATE_MISSING';
        }

        if (!is_string($version->change_reason) || trim($version->change_reason) === '') {
            $issues[] = 'CHANGE_REASON_MISSING';
        }

        if ($effectiveFrom !== null) {
            $collision = $this->database->table('tax_profile_version')
                ->where('tax_profile_id', $profile->id)
                ->where('status', 'PUBLISHED')
                ->where('published_effective_from', $effectiveFrom->format('Y-m-d'))
                ->fetch();

            if ($collision !== null) {
                $issues[] = 'PUBLISHED_EFFECTIVE_DATE_COLLISION';
            }
        }

        $assignments = $this->database->table('tax_profile_version_registration')
            ->where('tax_profile_version_id', $version->id)
            ->fetchAll();

        foreach ($assignments as $assignment) {
            $registration = $this->database->table('tax_registration')
                ->where('id', $assignment->tax_registration_id)
                ->fetch();

            if ($registration === null) {
                $issues[] = 'ASSIGNED_REGISTRATION_NOT_FOUND';
                continue;
            }

            if ($effectiveFrom !== null) {
                $validFrom = $this->readDate($registration->valid_from);
                $validTo = $registration->valid_to === null ? null : $this->readDate($registration->valid_to);

                if ($effectiveFrom < $validFrom || ($validTo !== null && $effectiveFrom > $validTo)) {
                    $issues[] = 'REGISTRATION_OUTSIDE_VALIDITY';
                }
            }

            if ($registration->verification_status !== 'VERIFIED' || $registration->verified_at === null) {
                $issues[] = 'REGISTRATION_NOT_VERIFIED';
            }
        }

        // Scénář, jurisdikce, režim a povinné role registrací zatím nemají
        // relační katalog pravidel. Nesmíme jejich požadavky hádat z názvu scénáře.
        if ((bool) $version->is_enabled) {
            $issues[] = 'SCENARIO_RULES_NOT_CONFIGURED';
        }

        return new TaxProfilePublicationValidation(
            $profileCode,
            $versionNo,
            array_values(array_unique($issues)),
        );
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

        throw new UnexpectedValueException('Daňová konfigurace obsahuje neplatné kalendářní datum.');
    }
}
