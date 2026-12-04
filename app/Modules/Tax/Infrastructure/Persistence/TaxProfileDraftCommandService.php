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
        bool $isEnabled = true,
    ): TaxProfileDraft {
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

                $profile = $this->database->table('tax_profile')->insert([
                    'sales_market_id' => $marketContext->marketId,
                    'code' => $profileCode,
                    'scenario_code' => $scenarioCode,
                    'name' => trim($name),
                ]);

                $this->database->table('tax_profile_version')->insert([
                    'tax_profile_id' => $profile->id,
                    'version_no' => 1,
                    'status' => 'DRAFT',
                    'effective_from' => $effectiveFrom->format('Y-m-d'),
                    'is_enabled' => $isEnabled,
                    'change_reason' => trim($changeReason),
                ]);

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
        bool $isEnabled = true,
    ): TaxProfileDraft {
        $this->assertProfileCode($profileCode);
        $this->assertVersionInput($changeReason);

        try {
            return $this->transaction->run(function () use (
                $marketContext,
                $profileCode,
                $effectiveFrom,
                $changeReason,
                $isEnabled,
            ): TaxProfileDraft {
                $profile = $this->findProfile($marketContext, $profileCode);
                if ($profile === null) {
                    throw TaxProfileDraftConflict::profileNotFound();
                }

                $latest = $this->database->table('tax_profile_version')
                    ->where('tax_profile_id', $profile->id)
                    ->order('version_no DESC')
                    ->limit(1)
                    ->fetch();
                $versionNo = $latest === null ? 1 : (int) $latest->version_no + 1;

                $this->database->table('tax_profile_version')->insert([
                    'tax_profile_id' => $profile->id,
                    'version_no' => $versionNo,
                    'status' => 'DRAFT',
                    'effective_from' => $effectiveFrom->format('Y-m-d'),
                    'is_enabled' => $isEnabled,
                    'change_reason' => trim($changeReason),
                ]);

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
        bool $isEnabled,
    ): TaxProfileDraft {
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
            $isEnabled,
        ): TaxProfileDraft {
            $profile = $this->findProfile($marketContext, $profileCode);
            if ($profile === null) {
                throw TaxProfileDraftConflict::profileNotFound();
            }

            $version = $this->database->table('tax_profile_version')
                ->where('tax_profile_id', $profile->id)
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

            return $this->toDraft($profile, $versionNo, $effectiveFrom, $changeReason, $isEnabled);
        });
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
        bool $isEnabled,
    ): TaxProfileDraft {
        return new TaxProfileDraft(
            (string) $profile->code,
            (string) $profile->scenario_code,
            (string) $profile->name,
            $versionNo,
            $isEnabled,
            $effectiveFrom->setTime(0, 0),
            trim($changeReason),
        );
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
