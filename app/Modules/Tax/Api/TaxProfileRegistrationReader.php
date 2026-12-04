<?php

declare(strict_types=1);

namespace App\Modules\Tax\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Tax\Api\Dto\TaxProfileRegistration;

/** Bezpečné čtení registrací přiřazených k verzi daňového profilu. */
interface TaxProfileRegistrationReader
{
    /**
     * Vrátí přiřazené registrace podle veřejné identity trhu, profilu a verze.
     *
     * Interní databázová ID nepřekračují hranici modulu Tax.
     *
     * @return list<TaxProfileRegistration>
     */
    public function findForProfileVersion(
        MarketContext $marketContext,
        string $profileCode,
        int $versionNo,
    ): array;
}
