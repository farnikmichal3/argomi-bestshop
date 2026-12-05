<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfilePublication;
use App\Modules\Tax\Api\TaxProfilePublicationValidator;
use App\Modules\Tax\Api\TaxProfilePublicationWriter;
use App\Modules\Tax\Domain\TaxProfilePublicationConflict;
use App\Shared\Application\Transaction\Transaction;
use DateTimeImmutable;
use DateTimeInterface;
use Nette\Database\Explorer;
use Nette\Database\UniqueConstraintViolationException;
use UnexpectedValueException;

/**
 * Atomická publikační operace. Nejprve získá zámek konceptu přes Explorer,
 * potom znovu provede validační bránu a až následně provede podmíněný přechod.
 */
final readonly class TaxProfilePublicationCommandService implements TaxProfilePublicationWriter
{
    public function __construct(
        private Explorer $database,
        private Transaction $transaction,
        private TaxProfilePublicationValidator $validator,
    ) {}

    public function publishDraft(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
        int $adminUserId,
    ): TaxProfilePublication {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]{0,63}\z/', $profileCode) !== 1) {
            throw new \InvalidArgumentException('Kód daňového profilu nemá platný formát.');
        }

        if ($versionNo < 1 || $adminUserId < 1) {
            throw new \InvalidArgumentException('Číslo verze a identita administrátora musí být kladné.');
        }

        try {
            return $this->transaction->run(function () use (
                $marketContext,
                $profileCode,
                $versionNo,
                $adminUserId,
            ): TaxProfilePublication {
                $profile = $this->database->table('tax_profile')
                    ->where('sales_market_id', $marketContext->marketId)
                    ->where('code', $profileCode)
                    ->fetch();

                if ($profile === null) {
                    throw TaxProfilePublicationConflict::draftNotFound();
                }

                $version = $this->database->table('tax_profile_version')
                    ->where('tax_profile_id', $profile->id)
                    ->where('version_no', $versionNo)
                    ->fetch();

                if ($version === null || $version->status !== 'DRAFT') {
                    throw TaxProfilePublicationConflict::draftNotFound();
                }

                $versionId = $this->readPositiveInt($version->getPrimary(), 'interní identita verze');

                // No-op update získá InnoDB řádkový zámek přes Nette Explorer.
                // Assignment trigger používá stejný zámek, takže se při validaci
                // nemůže souběžně změnit seznam registrací.
                $this->database->table('tax_profile_version')
                    ->where('id', $versionId)
                    ->where('status', 'DRAFT')
                    ->update(['version_no' => $versionNo]);

                $lockedVersion = $this->database->table('tax_profile_version')
                    ->where('id', $versionId)
                    ->where('status', 'DRAFT')
                    ->fetch();

                if ($lockedVersion === null) {
                    throw TaxProfilePublicationConflict::concurrentPublication();
                }

                $this->lockAssignedRegistrations($versionId);
                $this->assertAdministratorCanPublish($adminUserId);

                $validation = $this->validator->validateDraft($marketContext, $profileCode, $versionNo);
                if (!$validation->canPublish()) {
                    throw TaxProfilePublicationConflict::validationBlocked($validation->blockingIssues);
                }

                $scenarioRuleSetId = null;
                if ((bool) $lockedVersion->is_enabled) {
                    if ($validation->scenarioRuleSetVersionNo === null) {
                        throw TaxProfilePublicationConflict::validationBlocked(['SCENARIO_RULES_NOT_CONFIGURED']);
                    }

                    $ruleSet = $this->database->table('tax_scenario_rule_set')
                        ->where('scenario_code', $this->readString($profile->scenario_code, 'scénář daňového profilu'))
                        ->where('version_no', $validation->scenarioRuleSetVersionNo)
                        ->fetch();

                    if ($ruleSet === null) {
                        throw TaxProfilePublicationConflict::validationBlocked(['SCENARIO_RULES_NOT_CONFIGURED']);
                    }

                    $scenarioRuleSetId = $this->readPositiveInt(
                        $ruleSet->getPrimary(),
                        'interní identita scénářových pravidel',
                    );
                }

                $effectiveFrom = $this->readDate($lockedVersion->effective_from);
                $publishedAt = new DateTimeImmutable();

                $affected = $this->database->table('tax_profile_version')
                    ->where('id', $versionId)
                    ->where('status', 'DRAFT')
                    ->update([
                        'status' => 'PUBLISHED',
                        'published_at' => $publishedAt,
                        'admin_user_id' => $adminUserId,
                        'tax_scenario_rule_set_id' => $scenarioRuleSetId,
                    ]);

                if ($affected !== 1) {
                    throw TaxProfilePublicationConflict::concurrentPublication();
                }

                // Auditní událost je součástí stejné transakce jako publikace.
                // Do payloadu se ukládají jen stabilní kódy a bezpečná metadata.
                $this->database->table('tax_profile_audit_event')->insert([
                    'tax_profile_id' => $this->readPositiveInt($profile->getPrimary(), 'interní identita profilu'),
                    'tax_profile_version_id' => $versionId,
                    'tax_registration_id' => null,
                    'event_type' => 'PUBLISHED',
                    'actor_type' => 'ADMIN',
                    'admin_user_id' => $adminUserId,
                    'event_payload' => json_encode([
                        'profileCode' => $profileCode,
                        'versionNo' => $versionNo,
                        'effectiveFrom' => $effectiveFrom->format('Y-m-d'),
                        'isEnabled' => (bool) $lockedVersion->is_enabled,
                        'scenarioRuleSetVersionNo' => $validation->scenarioRuleSetVersionNo,
                    ], JSON_THROW_ON_ERROR),
                    'occurred_at' => $publishedAt,
                ]);

                return new TaxProfilePublication(
                    $profileCode,
                    $versionNo,
                    $effectiveFrom,
                    $publishedAt,
                    (bool) $lockedVersion->is_enabled,
                );
            });
        } catch (UniqueConstraintViolationException) {
            throw TaxProfilePublicationConflict::concurrentPublication();
        }
    }

    private function lockAssignedRegistrations(int $versionId): void
    {
        $assignments = $this->database->table('tax_profile_version_registration')
            ->where('tax_profile_version_id', $versionId)
            ->fetchAll();

        foreach ($assignments as $assignment) {
            $registrationId = $this->readPositiveInt(
                $assignment->tax_registration_id,
                'interní identita registrace',
            );
            $registration = $this->database->table('tax_registration')
                ->where('id', $registrationId)
                ->fetch();

            if ($registration === null) {
                continue;
            }

            // Stejná hodnota v UPDATE získá zámek řádku registrace.
            // Stav ověření tak nemůže být změněn mezi validací a publikací.
            $this->database->table('tax_registration')
                ->where('id', $registrationId)
                ->update(['verification_status' => $registration->verification_status]);
        }
    }

    private function assertAdministratorCanPublish(int $adminUserId): void
    {
        $administrator = $this->database->table('admin_user')
            ->where('id', $adminUserId)
            ->fetch();

        if ($administrator !== null) {
            $this->database->table('admin_user')
                ->where('id', $adminUserId)
                ->update(['status' => $administrator->status]);

            $administrator = $this->database->table('admin_user')
                ->where('id', $adminUserId)
                ->where('status', 'active')
                ->fetch();
        }

        $role = $this->database->table('admin_role')
            ->where('code', 'admin')
            ->fetch();

        if ($administrator === null || $role === null) {
            throw TaxProfilePublicationConflict::administratorNotAuthorized();
        }

        $assignment = $this->database->table('admin_user_role')
            ->where('admin_user_id', $adminUserId)
            ->where('admin_role_id', $role->id)
            ->fetch();

        if ($assignment === null) {
            throw TaxProfilePublicationConflict::administratorNotAuthorized();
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

        throw new UnexpectedValueException('Daňová konfigurace obsahuje neplatné datum účinnosti.');
    }
}
