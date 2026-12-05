<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Api\Dto;

use App\Modules\Catalog\Api\CustomerOptionTaxSupplyRole;

final readonly class ProductCustomerOptionValueData
{
    /** @param array<string,string> $translations */
    public function __construct(
        public int $id,
        public string $code,
        public int $sortOrder,
        public int $taxClassId,
        public CustomerOptionTaxSupplyRole $taxSupplyRole,
        public array $translations,
    ) {}
}
