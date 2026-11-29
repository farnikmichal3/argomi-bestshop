<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Persistence;

use App\Modules\Catalog\Api\Dto\ProductTemplateListItem;
use App\Modules\Catalog\Api\ProductTemplateReader;
use App\Modules\Catalog\Domain\Product\ProductStatus;
use App\Shared\Domain\Locale\Locale;
use Nette\Database\Explorer;
use UnexpectedValueException;

/**
 * Databázové čtení šablon; překlady se načítají dávkově pro explicitní locale.
 */
final readonly class DatabaseProductTemplateRepository implements ProductTemplateReader
{
    public function __construct(
        private Explorer $database,
    ) {}

    public function findTemplates(Locale $locale): array
    {
        $rows = $this->database->table('product')
            ->where('id IN (SELECT product_id FROM product_template)')
            ->order('id DESC')
            ->fetchAll();

        if ($rows === []) {
            return [];
        }

        $ids = [];
        foreach ($rows as $row) {
            $ids[] = $this->mapInteger($row->id, 'product.id');
            if ($row->status !== ProductStatus::Draft->value) {
                throw new UnexpectedValueException('Produktová šablona musí být konceptem.');
            }
        }

        $names = [];
        foreach ($this->database->table('product_translation')
            ->where('product_id', $ids)
            ->where('locale', $locale->getCode())
            ->fetchAll() as $translation) {
            $id = $this->mapInteger($translation->product_id, 'product_translation.product_id');
            if (!is_string($translation->name)) {
                throw new UnexpectedValueException('Překlad šablony neobsahuje platný název.');
            }
            $names[$id] = $translation->name;
        }

        $items = [];
        foreach ($rows as $row) {
            if (!is_string($row->code)) {
                throw new UnexpectedValueException('Šablona neobsahuje platný kód produktu.');
            }

            $id = $this->mapInteger($row->id, 'product.id');
            $items[] = new ProductTemplateListItem($id, $row->code, $names[$id] ?? null);
        }

        return $items;
    }

    public function isTemplate(int $productId): bool
    {
        if ($productId < 1) {
            return false;
        }

        return $this->database->table('product_template')
            ->where('product_id', $productId)
            ->fetch() !== null;
    }

    private function mapInteger(mixed $value, string $column): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        throw new UnexpectedValueException(sprintf('Sloupec %s neobsahuje platné celé číslo.', $column));
    }
}
