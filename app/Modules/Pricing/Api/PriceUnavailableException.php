<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Api;

use App\Modules\Market\Api\Dto\MarketContext;
use RuntimeException;

/**
 * Typovaná informace o ceně, která není nastavena pro požadovaný trh a měnu.
 *
 * Prezentační vrstvy mají použít translationKey; interní identifikátory
 * slouží pouze k dohledání problému v administraci.
 */
final class PriceUnavailableException extends RuntimeException
{
    public const TRANSLATION_KEY = 'pricing.price_unavailable';

    public function __construct(
        public readonly PriceSubjectType $subjectType,
        public readonly int $subjectId,
        public readonly MarketContext $marketContext,
    ) {
        parent::__construct('Cena není nastavena pro požadovaný trh a měnu.');
    }
}
