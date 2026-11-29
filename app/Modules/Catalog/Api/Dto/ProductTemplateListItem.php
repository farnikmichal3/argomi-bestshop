<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Api\Dto;

/**
 * Položka přehledu produktových šablon.
 */
final readonly class ProductTemplateListItem
{
    public function __construct(
        public int $id,
        public string $code,
        public ?string $name,
    ) {}
}
