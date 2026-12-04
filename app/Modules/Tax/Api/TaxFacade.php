<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Tax\Api\Dto\TaxClassOption;
use App\Modules\Tax\Api\Dto\TaxRate;
use App\Modules\Tax\Api\Dto\TaxProfileRegistration;
use App\Modules\Tax\Api\Dto\TaxRegistrationOverview;
use App\Modules\Tax\Api\Dto\TaxProfileVersion;
use App\Modules\Tax\Api\Dto\TaxProfileOverview;
use App\Modules\Tax\Api\Dto\TaxProfileDraft;
use App\Modules\Tax\Api\Dto\TaxProfilePublicationValidation;
use App\Modules\Tax\Api\Dto\TaxProfilePublication;
use App\Modules\Tax\Api\Dto\TaxCalculation;
use App\Modules\Tax\Api\Dto\RoundedTaxCalculation;
use App\Modules\Market\Api\Dto\MarketContext;
use App\Shared\Domain\Money\Money;
use App\Modules\Tax\Domain\TaxProfileDraftConflict as DomainTaxProfileDraftConflict;
use App\Modules\Tax\Domain\TaxProfileRegistrationAssignmentConflict as DomainTaxProfileRegistrationAssignmentConflict;
use DateTimeImmutable;

/**
 * Veřejná vstupní fasáda modulu Tax.
 *
 * Ostatní moduly používají fasádu pro společné daňové operace.
 */
final readonly class TaxFacade
{
    public function __construct(
        private TaxClassOptionReader $taxClassOptionReader,
        private TaxRateReader $taxRateReader,
        private TaxCalculator $taxCalculator,
        private TaxProfileRegistrationReader $taxProfileRegistrationReader,
        private TaxRegistrationCatalogReader $taxRegistrationCatalogReader,
        private TaxProfileVersionReader $taxProfileVersionReader,
        private TaxProfileOverviewReader $taxProfileOverviewReader,
        private TaxProfileDraftWriter $taxProfileDraftWriter,
        private TaxProfileRegistrationWriter $taxProfileRegistrationWriter,
        private TaxProfilePublicationValidator $taxProfilePublicationValidator,
        private TaxProfilePublicationWriter $taxProfilePublicationWriter,
    ) {}

    /** @return list<TaxClassOption> */
    public function findTaxClassOptions(): array
    {
        return $this->taxClassOptionReader->findOptions();
    }

    /** Vrátí sazbu platnou pro daňovou třídu, zemi a zadaný kalendářní den. */
    public function findEffectiveRate(
        int $taxClassId,
        string $countryCode,
        DateTimeImmutable $date,
    ): ?TaxRate {
        return $this->taxRateReader->findEffectiveRate($taxClassId, $countryCode, $date);
    }

    /** @return list<TaxProfileRegistration> */
    public function findProfileRegistrations(MarketContext $marketContext, string $profileCode, int $versionNo): array
    {
        return $this->taxProfileRegistrationReader->findForProfileVersion($marketContext, $profileCode, $versionNo);
    }

    /** @return list<TaxRegistrationOverview> */\n    public function findRegistrations(): array\n    {\n        return $this->taxRegistrationCatalogReader->findAll();\n    }\n\n    /** @return list<TaxRegistrationOverview> */
    public function findRegistrations(): array
    {
        return $this->taxRegistrationCatalogReader->findAll();
    }

    /** Vytvoří nový profil a jeho první koncept pro explicitní trh. */
    public function createDraftProfile(
        MarketContext $marketContext,
        string $profileCode,
        string $scenarioCode,
        string $name,
        DateTimeImmutable $effectiveFrom,
        string $changeReason,
        int $adminUserId,
        bool $isEnabled = true,
    ): TaxProfileDraft {
        try {
            return $this->taxProfileDraftWriter->createDraftProfile(
                $marketContext,
                $profileCode,
                $scenarioCode,
                $name,
                $effectiveFrom,
                $changeReason,
                $adminUserId,
                $isEnabled,
            );
        } catch (DomainTaxProfileDraftConflict $exception) {
            throw new TaxProfileDraftConflictException($exception->getMessage(), previous: $exception);
        }
    }

    /** Vytvoří další koncept verze existujícího profilu. */
    public function createDraftProfileVersion(
        MarketContext $marketContext,
        string $profileCode,
        DateTimeImmutable $effectiveFrom,
        string $changeReason,
        int $adminUserId,
        bool $isEnabled = true,
    ): TaxProfileDraft {
        try {
            return $this->taxProfileDraftWriter->createDraftVersion(
                $marketContext,
                $profileCode,
                $effectiveFrom,
                $changeReason,
                $adminUserId,
                $isEnabled,
            );
        } catch (DomainTaxProfileDraftConflict $exception) {
            throw new TaxProfileDraftConflictException($exception->getMessage(), previous: $exception);
        }
    }

    /** Upraví pouze koncept; publikovanou verzi databázová ochrana odmítne. */
    public function updateDraftProfileVersion(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
        DateTimeImmutable $effectiveFrom,
        string $changeReason,
        int $adminUserId,
        bool $isEnabled,
    ): TaxProfileDraft {
        try {
            return $this->taxProfileDraftWriter->updateDraftVersion(
                $marketContext,
                $profileCode,
                $versionNo,
                $effectiveFrom,
                $changeReason,
                $adminUserId,
                $isEnabled,
            );
        } catch (DomainTaxProfileDraftConflict $exception) {
            throw new TaxProfileDraftConflictException($exception->getMessage(), previous: $exception);
        }
    }

    /** Přiřadí registraci ke konkrétnímu konceptu profilu. */
    public function assignRegistrationToDraft(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
        string $registrationPublicId,
        TaxRegistrationUsage $usage,
        int $adminUserId,
    ): void {
        try {
            $this->taxProfileRegistrationWriter->assign(
                $marketContext,
                $profileCode,
                $versionNo,
                $registrationPublicId,
                $usage,
                $adminUserId,
            );
        } catch (DomainTaxProfileRegistrationAssignmentConflict $exception) {
            throw new TaxProfileRegistrationAssignmentConflictException($exception->getMessage(), previous: $exception);
        }
    }

    /** Odebere registraci z konceptu profilu; publikované vazby zůstávají neměnné. */
    public function unassignRegistrationFromDraft(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
        string $registrationPublicId,
        TaxRegistrationUsage $usage,
        int $adminUserId,
    ): void {
        try {
            $this->taxProfileRegistrationWriter->unassign(
                $marketContext,
                $profileCode,
                $versionNo,
                $registrationPublicId,
                $usage,
                $adminUserId,
            );
        } catch (DomainTaxProfileRegistrationAssignmentConflict $exception) {
            throw new TaxProfileRegistrationAssignmentConflictException($exception->getMessage(), previous: $exception);
        }
    }

    /** Ověří, zda lze koncept bezpečně publikovat; samotnou publikaci neprovádí. */
    public function validateProfileDraft(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
    ): TaxProfilePublicationValidation {
        return $this->taxProfilePublicationValidator->validateDraft($marketContext, $profileCode, $versionNo);
    }

    /** Publikuje validovaný koncept po potvrzení aktivním administrátorem. */
    public function publishProfileDraft(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
        int $adminUserId,
    ): TaxProfilePublication {
        return $this->taxProfilePublicationWriter->publishDraft(
            $marketContext,
            $profileCode,
            $versionNo,
            $adminUserId,
        );
    }

    /** Vrátí jedinou publikovanou verzi profilu účinnou pro trh, scénář a den. */
    public function findEffectiveProfile(MarketContext $marketContext, string $scenarioCode, DateTimeImmutable $effectiveDate): ?TaxProfileVersion
    {
        return $this->taxProfileVersionReader->findEffective($marketContext, $scenarioCode, $effectiveDate);
    }

    /** @return list<TaxProfileOverview> */
    public function findProfileOverviews(MarketContext $marketContext): array
    {
        return $this->taxProfileOverviewReader->findForMarket($marketContext);
    }

    /** Vypočítá přesnou DPH z částky bez DPH; nezaokrouhluje. */
    public function calculateFromNet(Money $net, TaxRate $rate): TaxCalculation
    {
        return $this->taxCalculator->calculateFromNet($net, $rate);
    }

    /** Vypočítá přesný základ a DPH z částky včetně DPH; nezaokrouhluje. */
    public function calculateFromGross(Money $gross, TaxRate $rate): TaxCalculation
    {
        return $this->taxCalculator->calculateFromGross($gross, $rate);
    }

    /** Zaokrouhlí DPH a zachová zadanou cenu bez DPH. */
    public function calculateRoundedFromNet(Money $net, TaxRate $rate): RoundedTaxCalculation
    {
        return $this->taxCalculator->calculateRoundedFromNet($net, $rate);
    }

    /** Zaokrouhlí DPH a zachová zadanou cenu včetně DPH. */
    public function calculateRoundedFromGross(Money $gross, TaxRate $rate): RoundedTaxCalculation
    {
        return $this->taxCalculator->calculateRoundedFromGross($gross, $rate);
    }
}
