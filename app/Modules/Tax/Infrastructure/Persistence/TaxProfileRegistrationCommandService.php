<?php

declare(strict_types=1);

namespace App\Modules\Tax\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\TaxProfileRegistrationWriter;
use App\Modules\Tax\Api\TaxRegistrationUsage;
use App\Modules\Tax\Domain\TaxProfileRegistrationAssignmentConflict;
use App\Shared\Application\Transaction\Transaction;
use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use Nette\Database\UniqueConstraintViolationException;
use UnexpectedValueException;

/** Transakční správa vazeb registrací; citlivé sloupce se vůbec nenačítají. */
final readonly class TaxProfileRegistrationCommandService implements TaxProfileRegistrationWriter
{
    public function __construct(
        private Explorer $database,
        private Transaction $transaction,
    ) {}

    public function assign(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
        string $registrationPublicId,
        TaxRegistrationUsage $usage,
        int $adminUserId,
    ): void {
        $this->assertInput($profileCode, $versionNo, $registrationPublicId);
        $this->assertActiveAdmin($adminUserId);

        try {
            $this->transaction->run(function () use (
                $marketContext,
                $profileCode,
                $versionNo,
                $registrationPublicId,
                $usage,
                $adminUserId,
            ): void {
                $version = $this->findVersion($marketContext, $profileCode, $versionNo);
                if ($version === null) {
                    throw TaxProfileRegistrationAssignmentConflict::draftNotFound();
                }

                if ($version->status !== 'DRAFT') {
                    throw TaxProfileRegistrationAssignmentConflict::draftNotFound();
                }

                $registration = $this->database->table('tax_registration')
                    ->where('public_id', $registrationPublicId)
                    ->fetch();
                if ($registration === null) {
                    throw TaxProfileRegistrationAssignmentConflict::registrationNotFound();
                }

                try {
                    $this->database->table('tax_profile_version_registration')->insert([
                        'tax_profile_version_id' => $this->readId($version),
                        'tax_registration_id' => $this->readId($registration),
                        'usage_code' => $usage->value,
                    ]);
                    $this->recordAuditEvent(
                        $this->readId($version),
                        $this->readId($registration),
                        $this->readIdFromValue($version->tax_profile_id),
                        'REGISTRATION_ASSIGNED',
                        $usage->value,
                        $registrationPublicId,
                        $adminUserId,
                    );
                } catch (UniqueConstraintViolationException) {
                    throw TaxProfileRegistrationAssignmentConflict::assignmentAlreadyExists();
                }
            });
        } catch (UniqueConstraintViolationException) {
            throw TaxProfileRegistrationAssignmentConflict::assignmentAlreadyExists();
        }
    }

    public function unassign(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
        string $registrationPublicId,
        TaxRegistrationUsage $usage,
        int $adminUserId,
    ): void {
        $this->assertInput($profileCode, $versionNo, $registrationPublicId);
        $this->assertActiveAdmin($adminUserId);

        $this->transaction->run(function () use (
            $marketContext,
            $profileCode,
            $versionNo,
            $registrationPublicId,
            $usage,
            $adminUserId,
        ): void {
            $version = $this->findVersion($marketContext, $profileCode, $versionNo);
            if ($version === null || $version->status !== 'DRAFT') {
                throw TaxProfileRegistrationAssignmentConflict::draftNotFound();
            }

            $registration = $this->database->table('tax_registration')
                ->where('public_id', $registrationPublicId)
                ->fetch();
            if ($registration === null) {
                throw TaxProfileRegistrationAssignmentConflict::registrationNotFound();
            }

            $assignment = $this->database->table('tax_profile_version_registration')
                ->where('tax_profile_version_id', $this->readId($version))
                ->where('tax_registration_id', $this->readId($registration))
                ->where('usage_code', $usage->value)
                ->fetch();

            if ($assignment === null) {
                throw TaxProfileRegistrationAssignmentConflict::assignmentNotFound();
            }

            $assignment->delete();
            $this->recordAuditEvent(
                $this->readId($version),
                $this->readId($registration),
                $this->readIdFromValue($version->tax_profile_id),
                'REGISTRATION_UNASSIGNED',
                $usage->value,
                $registrationPublicId,
                $adminUserId,
            );
        });
    }

    private function findVersion(MarketContext $marketContext, string $profileCode, int $versionNo): ?ActiveRow
    {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]{0,63}\z/', $profileCode) !== 1) {
            throw new \InvalidArgumentException('Kód daňového profilu nemá platný formát.');
        }

        $profile = $this->database->table('tax_profile')
            ->where('sales_market_id', $marketContext->marketId)
            ->where('code', $profileCode)
            ->fetch();
        if ($profile === null) {
            throw TaxProfileRegistrationAssignmentConflict::profileNotFound();
        }

        return $this->database->table('tax_profile_version')
            ->where('tax_profile_id', $this->readId($profile))
            ->where('version_no', $versionNo)
            ->fetch();
    }

    private function assertInput(string $profileCode, int $versionNo, string $registrationPublicId): void
    {
        if (preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]{0,63}\z/', $profileCode) !== 1) {
            throw new \InvalidArgumentException('Kód daňového profilu nemá platný formát.');
        }

        if ($versionNo < 1) {
            throw new \InvalidArgumentException('Číslo verze daňového profilu musí být kladné.');
        }

        if (preg_match('/\A[0-7][0-9A-HJKMNP-TV-Z]{25}\z/', $registrationPublicId) !== 1) {
            throw new \InvalidArgumentException('Veřejné ID daňové registrace musí být kanonický ULID.');
        }
    }

    private function recordAuditEvent(
        int $versionId,
        int $registrationId,
        int $profileId,
        string $eventType,
        string $usageCode,
        string $registrationPublicId,
        int $adminUserId,
    ): void {
        $this->database->table('tax_profile_audit_event')->insert([
            'tax_profile_id' => $profileId,
            'tax_profile_version_id' => $versionId,
            'tax_registration_id' => $registrationId,
            'event_type' => $eventType,
            'actor_type' => 'ADMIN',
            'admin_user_id' => $adminUserId,
            'event_payload' => json_encode([
                'usageCode' => $usageCode,
                'registrationPublicId' => $registrationPublicId,
            ], JSON_THROW_ON_ERROR),
            'occurred_at' => new \DateTimeImmutable(),
        ]);
    }

    private function assertActiveAdmin(int $adminUserId): void
    {
        if ($adminUserId < 1 || $this->database->table('admin_user')->where('id', $adminUserId)->where('status', 'active')->fetch() === null) {
            throw new \\InvalidArgumentException('Aktivní administrátor nebyl ověřen.');
        }
    }

    private function readIdFromValue(mixed $value): int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }

        throw new \UnexpectedValueException('Daňový záznam má neplatnou interní identitu.');
    }

    private function readId(ActiveRow $row): int
    {
        $id = $row->getPrimary();
        if (is_int($id) && $id > 0) {
            return $id;
        }

        if (is_string($id) && ctype_digit($id) && (int) $id > 0) {
            return (int) $id;
        }

        throw new UnexpectedValueException('Daňový záznam má neplatnou interní identitu.');
    }
}
