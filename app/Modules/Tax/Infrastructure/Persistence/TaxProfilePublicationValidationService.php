<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfilePublicationValidation;
use App\Modules\Tax\Api\TaxProfilePublicationValidator;
use App\Modules\Tax\Api\TaxRegistrationUsage;
use App\Modules\Tax\Domain\TaxJurisdictionRole;
use App\Modules\Tax\Domain\TaxRegimeKind;
use App\Modules\Tax\Domain\TaxScenarioRegistrationPolicy;
use App\Modules\Tax\Domain\TaxScenarioSupportStatus;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use UnexpectedValueException;

/**
 * Fail-closed publikační brána. Pravidla vybírá podle scénáře a data účinnosti;
 * neodvozuje právní požadavky z názvů scénářů ani z měny trhu.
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

        /** @var array<string, list<string>> $assignedCountriesByUsage */
        $assignedCountriesByUsage = [];

        foreach ($assignments as $assignment) {
            $usage = TaxRegistrationUsage::tryFrom($this->readString($assignment->usage_code, 'role registrace'));
            if ($usage === null) {
                $issues[] = 'REGISTRATION_ROLE_UNKNOWN';
                continue;
            }

            $registration = $this->database->table('tax_registration')
                ->where('id', $assignment->tax_registration_id)
                ->fetch();

            if ($registration === null) {
                $issues[] = 'ASSIGNED_REGISTRATION_NOT_FOUND';
                continue;
            }

            $assignedCountriesByUsage[$usage->value][] = $this->readString($registration->issuing_country_code, 'země vydání registrace');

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

        $scenarioRuleSetVersionNo = null;
        if ((bool) $version->is_enabled) {
            if ($effectiveFrom === null) {
                $issues[] = 'SCENARIO_RULES_NOT_CONFIGURED';
            } else {
                $ruleSet = $this->database->table('tax_scenario_rule_set')
                    ->where('scenario_code', $this->readString($profile->scenario_code, 'scénář daňového profilu'))
                    ->where('effective_from <= ?', $effectiveFrom->format('Y-m-d'))
                    ->order('effective_from DESC')
                    ->fetch();

                if ($ruleSet === null) {
                    $issues[] = 'SCENARIO_RULES_NOT_CONFIGURED';
                } else {
                    $scenarioRuleSetVersionNo = $this->readPositiveInt(
                        $ruleSet->version_no,
                        'verze scénářových pravidel',
                    );
                    $ruleSetId = $this->readPositiveInt(
                        $ruleSet->getPrimary(),
                        'interní identita scénářových pravidel',
                    );

                    $supportStatus = TaxScenarioSupportStatus::tryFrom($this->readString($ruleSet->support_status, 'stav podpory scénáře'));
                    if ($supportStatus !== TaxScenarioSupportStatus::Configurable) {
                        $issues[] = 'SCENARIO_NOT_AUTOMATICALLY_SUPPORTED';
                    }

                    $this->validateJurisdictions($ruleSetId, $issues);
                    $this->validateRegimes($ruleSetId, $issues);
                    $this->validateRegistrationRequirements(
                        $ruleSetId,
                        TaxScenarioRegistrationPolicy::tryFrom($this->readString($ruleSet->registration_policy, 'politika registrací scénáře')),
                        $assignments,
                        $assignedCountriesByUsage,
                        $issues,
                    );
                }
            }
        }

        $blockingIssues = array_values(array_unique($issues));
        if ($blockingIssues !== []) {
            $scenarioRuleSetVersionNo = null;
        }

        return new TaxProfilePublicationValidation(
            $profileCode,
            $versionNo,
            $blockingIssues,
            $scenarioRuleSetVersionNo,
        );
    }

    /** @param list<string> $issues */
    private function validateJurisdictions(int|string $ruleSetId, array &$issues): void
    {
        $rules = $this->database->table('tax_scenario_rule_set_jurisdiction')
            ->where('tax_scenario_rule_set_id', $ruleSetId)
            ->fetchAll();

        $hasRequiredTaxingJurisdiction = false;
        foreach ($rules as $rule) {
            $role = TaxJurisdictionRole::tryFrom($this->readString($rule->jurisdiction_role, 'role jurisdikce'));
            if ($role === TaxJurisdictionRole::Taxing && (bool) $rule->is_required) {
                $hasRequiredTaxingJurisdiction = true;
            }
        }

        if (!$hasRequiredTaxingJurisdiction) {
            $issues[] = 'SCENARIO_JURISDICTIONS_NOT_CONFIGURED';
        }
    }

    /** @param list<string> $issues */
    private function validateRegimes(int|string $ruleSetId, array &$issues): void
    {
        $rules = $this->database->table('tax_scenario_rule_set_regime')
            ->where('tax_scenario_rule_set_id', $ruleSetId)
            ->fetchAll();

        if ($rules === []) {
            $issues[] = 'SCENARIO_REGIMES_NOT_CONFIGURED';
            return;
        }

        foreach ($rules as $rule) {
            $regime = $this->database->table('tax_regime_catalog')
                ->where('id', $rule->tax_regime_catalog_id)
                ->fetch();

            $regimeKind = $regime === null
                ? null
                : TaxRegimeKind::tryFrom($this->readString($regime->regime_kind, 'typ daňového režimu'));

            if ($regimeKind === null || $regimeKind === TaxRegimeKind::Other) {
                $issues[] = 'SCENARIO_REGIME_INVALID';
            }
        }
    }

    /**
     * @param array<int|string, ActiveRow> $assignments
     * @param array<string, list<string>> $assignedCountriesByUsage
     * @param list<string> $issues
     */
    private function validateRegistrationRequirements(
        int|string $ruleSetId,
        ?TaxScenarioRegistrationPolicy $policy,
        array $assignments,
        array $assignedCountriesByUsage,
        array &$issues,
    ): void {
        if ($policy === null) {
            $issues[] = 'SCENARIO_REGISTRATION_RULES_INCOMPLETE';
            return;
        }

        $requirements = $this->database->table('tax_scenario_rule_set_registration_requirement')
            ->where('tax_scenario_rule_set_id', $ruleSetId)
            ->fetchAll();

        $requiredCount = 0;
        $allowedByUsage = [];
        foreach ($requirements as $requirement) {
            $usage = TaxRegistrationUsage::tryFrom($this->readString($requirement->usage_code, 'role požadované registrace'));
            if ($usage === null) {
                $issues[] = 'SCENARIO_REGISTRATION_RULE_INVALID';
                continue;
            }

            $allowedByUsage[$usage->value][] = $requirement;
            if ($requirement->requirement_status !== 'REQUIRED') {
                continue;
            }

            $requiredCount++;
            $assignedCountries = $assignedCountriesByUsage[$usage->value] ?? [];
            $issuingCountry = $requirement->issuing_country_code === null
                ? null
                : $this->readString($requirement->issuing_country_code, 'země požadované registrace');

            $matches = $issuingCountry === null
                ? $assignedCountries
                : array_values(array_filter(
                    $assignedCountries,
                    static fn (string $country): bool => $country === $issuingCountry,
                ));

            if ($matches === []) {
                $issues[] = $assignedCountries === []
                    ? 'REQUIRED_REGISTRATION_MISSING'
                    : 'REGISTRATION_ISSUING_COUNTRY_MISMATCH';
            } elseif (count($matches) > 1) {
                $issues[] = 'REQUIRED_REGISTRATION_AMBIGUOUS';
            }
        }

        if (
            ($policy === TaxScenarioRegistrationPolicy::None && $requirements !== [])
            || ($policy === TaxScenarioRegistrationPolicy::Optional && $requirements === [])
            || ($policy === TaxScenarioRegistrationPolicy::Required && $requiredCount === 0)
        ) {
            $issues[] = 'SCENARIO_REGISTRATION_RULES_INCOMPLETE';
        }

        if ($policy === TaxScenarioRegistrationPolicy::None && $assignments !== []) {
            $issues[] = 'REGISTRATION_NOT_ALLOWED';
        }

        foreach ($assignedCountriesByUsage as $usageCode => $assignedCountries) {
            $allowedRequirements = $allowedByUsage[$usageCode] ?? [];
            if ($allowedRequirements === []) {
                $issues[] = 'REGISTRATION_ROLE_NOT_ALLOWED';
                continue;
            }

            foreach ($assignedCountries as $countryCode) {
                $countryAllowed = false;
                foreach ($allowedRequirements as $allowedRequirement) {
                    $requiredCountry = $allowedRequirement->issuing_country_code;
                    if ($requiredCountry === null || $this->readString($requiredCountry, 'povolená země registrace') === $countryCode) {
                        $countryAllowed = true;
                        break;
                    }
                }

                if (!$countryAllowed) {
                    $issues[] = 'REGISTRATION_ISSUING_COUNTRY_MISMATCH';
                }
            }
        }
    }

    private function readString(mixed $value, string $field): string
    {
        if (is_string($value)) {
            return $value;
        }

        throw new UnexpectedValueException(sprintf('Daňová konfigurace obsahuje neplatné textové pole %s.', $field));
    }

    private function readPositiveInt(mixed $value, string $field): int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }

        throw new UnexpectedValueException(sprintf('Daňová konfigurace obsahuje neplatné pole %s.', $field));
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
