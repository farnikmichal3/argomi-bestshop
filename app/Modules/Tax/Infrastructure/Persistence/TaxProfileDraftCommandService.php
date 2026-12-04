<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfileDraft;
use App\Modules\Tax\Api\TaxProfileDraftWriter;
use App\Modules\Tax\Domain\TaxProfileDraftConflict;
use App\Shared\Application\Transaction\Transaction;
use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use Nette\Database\UniqueConstraintViolationException;
use UnexpectedValueException;

/**
 * Transakční zápis konceptů profilů. Veřejná identita je vždy trh + kód profilu
 * + číslo verze; interní ID a ActiveRow neopouštějí persistence vrstvu.
 */
final readonly class TaxProfileDraftCommandService implements TaxProfileDraftWriter
{
    public function __construct(
        private Explorer $database,
        private Transaction $transaction,
    ) {}

    public function createDraftProfile(
        MarketContext $marketContext,
        string $profileCode,
        string $scenarioCode,
        string $name,
        \DateTimeImmutable $effectiveFrom,
        string $changeReason,
        int $adminUserId,
        bool $isEnabled = true,
    ): TaxProfileDraft {
        $this->assertActiveAdmin($adminUserId);
        $this->assertProfileInput($profileCode, $scenarioCode, $name);
        $this->assertVersionInput($changeReason);

        try {
            return $this->transaction->run(function () use (
                $marketContext,
                $profileCode,
                $scenarioCode,
                $name,
                $effectiveFrom,
                $changeReason,
                $adminUserId,
                $isEnabled,
            ): TaxProfileDraft {
                $existing = $this->database->table('tax_profile')
                    ->where('sales_market_id', $marketContext->marketId)
                    ->where('code', $profileCode)
                    ->fetch();

                if ($existing !== null) {
                    throw TaxProfileDraftConflict::profileAlreadyExists();
                }

                $scenario = $this->database->table('tax_profile')
                    ->where('sales_market_id', $marketContext->marketId)
                    ->where('scenario_code', $scenarioCode)
                    ->fetch();

                if ($scenario !== null) {
                    throw TaxProfileDraftConflict::scenarioAlreadyExists();
                }

                $this->database->table('tax_profile')->insert([
                    'sales_market_id' => $marketContext->marketId,
                    'code' => $profileCode,
                    'scenario_code' => $scenarioCode,
                    'name' => trim($name),
                ]);

                $profile = $this->findProfile($marketContext, $profileCode);
                if ($profile === null) {
                    throw new UnexpectedValueException('Vytvořený daňový profil se nepodařilo znovu načíst.');
                }

                $this->database->table('tax_profile_version')->insert([
                    'tax_profile_id' => $this->readProfileId($profile),
                    'version_no' => 1,
                    'status' => 'DRAFT',
                    'effective_from' => $effectiveFrom->format('Y-m-d'),
                    'is_enabled' => $isEnabled,
                    'change_reason' => trim($changeReason),
                ]);

                $version = $this->findVersionByNumber($this->readProfileId($profile), 1);
                if ($version === null) {
                    throw new UnexpectedValueException('Vytvořenou verzi daňového profilu se nepodařilo znovu načíst.');
                }
                $this->recordAuditEvent(
                    $this->readProfileId($profile),
                    $this->readPositiveInt($version->getPrimary(), 'interní identita verze'),
                    'DRAFT_CREATED',
                    $adminUserId,
                    [
                        'profileCode' => $profileCode,
                        'versionNo' => 1,
                        'scenarioCode' => $scenarioCode,
                        'effectiveFrom' => $effectiveFrom->format('Y-m-d'),
                        'isEnabled' => $isEnabled,
                    ],
                );

                return new TaxProfileDraft(
                    $profileCode,
                    $scenarioCode,
                    trim($name),
                    1,
                    $isEnabled,
                    $effectiveFrom->setTime(0, 0),
                    trim($changeReason),
                );
            });
        } catch (UniqueConstraintViolationException) {
            throw TaxProfileDraftConflict::concurrentChange();
        }
    }

    public function createDraftVersion(
        MarketContext $marketContext,
        string $profileCode,
        \DateTimeImmutable $effectiveFrom,
        string $changeReason,
        int $adminUserId,
        bool $isEnabled = true,
    ): TaxProfileDraft {
        $this->assertActiveAdmin($adminUserId);
        $this->assertProfileCode($profileCode);
        $this->assertVersionInput($changeReason);

        try {
            return $this->transaction->run(function () use (
                $marketContext,
                $profileCode,
                $effectiveFrom,
                $changeReason,
                $adminUserId,
                $isEnabled,
            ): TaxProfileDraft {
                $profile = $this->findProfile($marketContext, $profileCode);
                if ($profile === null) {
                    throw TaxProfileDraftConflict::profileNotFound();
                }

                $latest = $this->database->table('tax_profile_version')
                    ->where('tax_profile_id', $this->readProfileId($profile))
                    ->order('version_no DESC')
                    ->limit(1)
                    ->fetch();
                $versionNo = $latest === null ? 1 : $this->readPositiveInt($latest->version_no, 'číslo verze') + 1;

                $this->database->table('tax_profile_version')->insert([
                    'tax_profile_id' => $this->readProfileId($profile),
                    'version_no' => $versionNo,
                    'status' => 'DRAFT',
                    'effective_from' => $effectiveFrom->format('Y-m-d'),
                    'is_enabled' => $isEnabled,
                    'change_reason' => trim($changeReason),
                ]);

                $version = $this->findVersionByNumber($this->readProfileId($profile), $versionNo);
                if ($version === null) {
                    throw new UnexpectedValueException('Vytvořenou verzi daňového profilu se nepodařilo znovu načíst.');
                }
                $this->recordAuditEvent(
                    $this->readProfileId($profile),
                    $this->readPositiveInt($version->getPrimary(), 'interní identita verze'),
                    'DRAFT_CREATED',
                    $adminUserId,
                    [
                        'profileCode' => $profileCode,
                        'versionNo' => $versionNo,
                        'effectiveFrom' => $effectiveFrom->format('Y-m-d'),
                        'isEnabled' => $isEnabled,
                    ],
                );

                return $this->toDraft($profile, $versionNo, $effectiveFrom, $changeReason, $isEnabled);
            });
        } catch (UniqueConstraintViolationException) {
            throw TaxProfileDraftConflict::concurrentChange();
        }
    }

    public function updateDraftVersion(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
        \DateTimeImmutable $effectiveFrom,
        string $changeReason,
        int $adminUserId,
        bool $isEnabled,
    ): TaxProfileDraft {
        $this->assertActiveAdmin($adminUserId);
        $this->assertProfileCode($profileCode);
        $this->assertVersionInput($changeReason);
        if ($versionNo < 1) {
            throw new \InvalidArgumentException('Číslo verze daňového profilu musí být kladné.');
        }

        return $this->transaction->run(function () use (
            $marketContext,
            $profileCode,
            $versionNo,
            $effectiveFrom,
            $changeReason,
            $adminUserId,
            $isEnabled,
        ): TaxProfileDraft {
            $profile = $this->findProfile($marketContext, $profileCode);
            if ($profile === null) {
                throw TaxProfileDraftConflict::profileNotFound();
            }

            $version = $this->database->table('tax_profile_version')
                ->where('tax_profile_id', $this->readProfileId($profile))
                ->where('version_no', $versionNo)
                ->fetch();

            if ($version === null || $version->status !== 'DRAFT') {
                throw TaxProfileDraftConflict::draftNotFound();
            }

            $version->update([
                'effective_from' => $effectiveFrom->format('Y-m-d'),
                'is_enabled' => $isEnabled,
                'change_reason' => trim($changeReason),
            ]);

            $this->recordAuditEvent(
                $this->readProfileId($profile),
                $this->readPositiveInt($version->getPrimary(), 'interní identita verze'),
                'DRAFT_UPDATED',
                $adminUserId,
                [
                    'profileCode' => $profileCode,
                    'versionNo' => $versionNo,
                    'effectiveFrom' => $effectiveFrom->format('Y-m-d'),
                    'isEnabled' => $isEnabled,
                ],
            );

            return $this->toDraft($profile, $versionNo, $effectiveFrom, $changeReason, $isEnabled);
        });
    }

    private function findVersionByNumber(int $profileId, int $versionNo): ?ActiveRow
    {
        return $this->database->table('tax_profile_version')
            ->where('tax_profile_id', $profileId)
            ->where('version_no', $versionNo)
            ->fetch();
    }

    /** @param array<string, bool|int|string> $payload */
    private function recordAuditEvent(int $profileId, int $versionId, string $eventType, int $adminUserId, array $payload): void
    {
        $this->database->table('tax_profile_audit_event')->insert([
            'tax_profile_id' => $profileId,
            'tax_profile_version_id' => $versionId,
            'tax_registration_id' => null,
            'event_type' => $eventType,
            'actor_type' => 'ADMIN',
            'admin_user_id' => $adminUserId,
            'event_payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'occurred_at' => new \DateTimeImmutable(),
        ]);
    }

    private function assertActiveAdmin(int $adminUserId): void
    {
        if ($adminUserId < 1 || $this->database->table('admin_user')->where('id', $adminUserId)->where('status', 'active')->fetch() === null) {
            throw new \\InvalidArgumentException('Aktivní administrátor nebyl ověřen.');
        }
    }

    private function assertActiveAdmin(int $adminUserId): void
    {
        if ($adminUserId < 1 || $this->database->table('admin_user')->where('id', $adminUserId)->where('status', 'active')->fetch() === null) {
            throw new \\InvalidArgumentException('Aktivní administrátor nebyl ověřen.');
        }
    }

    private function findProfile(MarketContext $marketContext, string $profileCode): ?ActiveRow
    {
        return $this->database->table('tax_profile')
            ->where('sales_market_id', $marketContext->marketId)
            ->where('code', $profileCode)
            ->fetch();
    }

    private function toDraft(
        ActiveRow $profile,
        int $versionNo,
        \DateTimeImmutable $effectiveFrom,
        string $changeReason,
        int $adminUserId,
        bool $isEnabled,
    ): TaxProfileDraft {
        return new TaxProfileDraft(
            $this->readString($profile->code, 'kód profilu'),
            $this->readString($profile->scenario_code, 'kód scénáře'),
            $this->readString($profile->name, 'název profilu'),
            $versionNo,
            $isEnabled,
            $effectiveFrom->setTime(0, 0),
            trim($changeReason),
        );
    }

    private function readProfileId(ActiveRow $profile): int
    {
        $id = $profile->getPrimary();
        if (is_int($id) && $id > 0) {
            return $id;
        }

        if (is_string($id) && ctype_digit($id) && (int) $id > 0) {
            return (int) $id;
        }

        throw new UnexpectedValueException('Daňový profil má neplatnou interní identitu.');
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

    private function readString(mixed $value, string $field): string
    {
        if (!is_string($value) || $value === '') {
            throw new UnexpectedValueException(sprintf('Daňový profil obsahuje neplatné pole %s.', $field));
        }

        return $value;
    }

    private function assertProfileInput(string $profileCode, string $scenarioCode, string $name): void
    {
        $this->assertProfileCode($profileCode);
        if (preg_match('/\A[A-Z][A-Z0-9_]{0,63}\z/', $scenarioCode) !== 1) {
            throw new \InvalidArgumentException('Kód daňového scénáře nemá platný formát.');
        }

        if (trim($name) === '' || mb_strlen($name) > 120) {
            throw new \InvalidArgumentException('Název daňového profilu musí mít 1 až 120 znaků.');
        }
    }

    private function assertProfileCode(string $profileCode): void
    {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]{0,63}\z/', $profileCode) !== 1) {
            throw new \InvalidArgumentException('Kód daňového profilu nemá platný formát.');
        }
    }

    private function assertVersionInput(string $changeReason): void
    {
        if (trim($changeReason) === '' || mb_strlen($changeReason) > 500) {
            throw new \InvalidArgumentException('Důvod změny musí mít 1 až 500 znaků.');
        }
    }
}
