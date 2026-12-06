<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Infrastructure\Persistence;

use App\Modules\Market\Api\Dto\MarketContext;
use App\Modules\Market\Api\MarketContextReader;
use App\Modules\Pricing\Api\Dto\CustomerOptionPrice;
use App\Modules\Pricing\Api\Dto\VariantPrice;
use App\Modules\Pricing\Api\PriceWriter;
use App\Modules\Pricing\Application\PricingPermissionResolver;
use App\Shared\Application\Transaction\Transaction;
use App\Shared\Domain\Money\Money;
use InvalidArgumentException;
use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use Nette\Security\User;
use UnexpectedValueException;

/**
 * Atomicky ukládá ceny a jejich neměnnou historii.
 *
 * Zápis je povolen pouze aktivnímu administrátorovi a pouze do ověřeného
 * aktivního trhu s povolenou měnou. Částky se předávají v minor units.
 */
final readonly class PriceCommandService implements PriceWriter
{
    public function __construct(
        private Explorer $database,
        private Transaction $transaction,
        private MarketContextReader $marketContextReader,
        private PricingPermissionResolver $pricingPermissionResolver,
        private User $user,
    ) {}

    public function saveVariantPrice(
        int $productVariantId,
        MarketContext $marketContext,
        int $amountMinor,
        bool $taxIncluded,
        int $adminUserId,
        ?string $note = null,
    ): VariantPrice {
        if ($productVariantId < 1 || $amountMinor < 0) {
            throw new InvalidArgumentException('Varianta musí mít kladné ID a nezápornou cenu.');
        }

        $note = $this->validateNote($note);

        return $this->transaction->run(function () use (
            $productVariantId,
            $marketContext,
            $amountMinor,
            $taxIncluded,
            $adminUserId,
            $note,
        ): VariantPrice {
            $this->validateContext($marketContext);
            $this->assertActiveAdmin($adminUserId);

            $selection = $this->database->table('variant_price')
                ->where('product_variant_id', $productVariantId)
                ->where('sales_market_id', $marketContext->marketId)
                ->where('currency', $marketContext->currency->code);
            $row = $selection->fetch();

            if ($row !== null) {
                if ($this->readInteger($row->amount_minor) === $amountMinor && $this->readBoolean($row->tax_included) === $taxIncluded) {
                    return new VariantPrice(
                        $productVariantId,
                        $marketContext->marketId,
                        new Money($amountMinor, $marketContext->currency),
                        $taxIncluded,
                    );
                }

                $row->update(['amount_minor' => $amountMinor, 'tax_included' => $taxIncluded]);
            } else {
                $this->database->table('variant_price')->insert([
                    'product_variant_id' => $productVariantId,
                    'sales_market_id' => $marketContext->marketId,
                    'currency' => $marketContext->currency->code,
                    'amount_minor' => $amountMinor,
                    'tax_included' => $taxIncluded,
                ]);
            }

            $this->database->table('variant_price_history')->insert([
                'product_variant_id' => $productVariantId,
                'sales_market_id' => $marketContext->marketId,
                'currency' => $marketContext->currency->code,
                'amount_minor' => $amountMinor,
                'tax_included' => $taxIncluded,
                'effective_at' => $this->nextEffectiveAt('variant_price_history', [
                    'product_variant_id' => $productVariantId,
                    'sales_market_id' => $marketContext->marketId,
                    'currency' => $marketContext->currency->code,
                ]),
                'change_source' => 'manual',
                'note' => $note,
                'admin_user_id' => $adminUserId,
            ]);

            return new VariantPrice(
                $productVariantId,
                $marketContext->marketId,
                new Money($amountMinor, $marketContext->currency),
                $taxIncluded,
            );
        });
    }

    public function saveCustomerOptionPrice(
        int $productOptionValueId,
        MarketContext $marketContext,
        int $deltaMinor,
        bool $taxIncluded,
        int $adminUserId,
        ?string $note = null,
    ): CustomerOptionPrice {
        if ($productOptionValueId < 1) {
            throw new InvalidArgumentException('ID hodnoty zákaznické volby musí být kladné.');
        }

        $note = $this->validateNote($note);

        return $this->transaction->run(function () use (
            $productOptionValueId,
            $marketContext,
            $deltaMinor,
            $taxIncluded,
            $adminUserId,
            $note,
        ): CustomerOptionPrice {
            $this->validateContext($marketContext);
            $this->assertActiveAdmin($adminUserId);

            $selection = $this->database->table('option_value_price')
                ->where('product_option_value_id', $productOptionValueId)
                ->where('sales_market_id', $marketContext->marketId)
                ->where('currency', $marketContext->currency->code);
            $row = $selection->fetch();

            if ($row !== null) {
                if ($this->readInteger($row->delta_minor) === $deltaMinor && $this->readBoolean($row->tax_included) === $taxIncluded) {
                    return new CustomerOptionPrice(
                        $productOptionValueId,
                        $marketContext->marketId,
                        new Money($deltaMinor, $marketContext->currency),
                        $taxIncluded,
                    );
                }

                $row->update(['delta_minor' => $deltaMinor, 'tax_included' => $taxIncluded]);
            } else {
                $this->database->table('option_value_price')->insert([
                    'product_option_value_id' => $productOptionValueId,
                    'sales_market_id' => $marketContext->marketId,
                    'currency' => $marketContext->currency->code,
                    'delta_minor' => $deltaMinor,
                    'tax_included' => $taxIncluded,
                ]);
            }

            $this->database->table('option_value_price_history')->insert([
                'product_option_value_id' => $productOptionValueId,
                'sales_market_id' => $marketContext->marketId,
                'currency' => $marketContext->currency->code,
                'delta_minor' => $deltaMinor,
                'tax_included' => $taxIncluded,
                'effective_at' => $this->nextEffectiveAt('option_value_price_history', [
                    'product_option_value_id' => $productOptionValueId,
                    'sales_market_id' => $marketContext->marketId,
                    'currency' => $marketContext->currency->code,
                ]),
                'change_source' => 'manual',
                'note' => $note,
                'admin_user_id' => $adminUserId,
            ]);

            return new CustomerOptionPrice(
                $productOptionValueId,
                $marketContext->marketId,
                new Money($deltaMinor, $marketContext->currency),
                $taxIncluded,
            );
        });
    }

    /**
     * Vrátí přesný UTC čas, který je pro daný cenový bod vždy novější
     * než poslední auditní záznam. DB ukládá DATETIME(6), proto zachováváme
     * mikrosekundy i při několika změnách během jedné sekundy.
     *
     * @param array<string, int|string> $criteria
     */
    private function nextEffectiveAt(string $table, array $criteria): string
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $latest = $this->database->table($table)
            ->where($criteria)
            ->order('effective_at DESC')
            ->limit(1)
            ->fetch();

        if ($latest !== null) {
            $latestValue = $latest->effective_at;
            if ($latestValue instanceof \DateTimeInterface) {
                $latestAt = \DateTimeImmutable::createFromInterface($latestValue);
            } elseif (is_string($latestValue)) {
                $latestAt = new \DateTimeImmutable($latestValue, new \DateTimeZone('UTC'));
            } else {
                throw new UnexpectedValueException('Historie ceny obsahuje neplatný čas změny.');
            }

            if ($now <= $latestAt) {
                $now = $latestAt->modify('+1 microsecond');
            }
        }

        return $now->format('Y-m-d H:i:s.u');
    }

    private function validateContext(MarketContext $context): void
    {
        $resolved = $this->marketContextReader->resolve($context->marketCode, $context->currency);
        if (
            $resolved->marketId !== $context->marketId
            || $resolved->countryCode !== $context->countryCode
            || $resolved->defaultLocale !== $context->defaultLocale
        ) {
            throw new InvalidArgumentException('Předaný tržní kontext neodpovídá aktuální konfiguraci trhu.');
        }
    }

    private function assertActiveAdmin(int $adminUserId): void
    {
        if (
            $adminUserId < 1
            || !$this->user->isLoggedIn()
            || (string) $this->user->getId() !== (string) $adminUserId
            || !$this->pricingPermissionResolver->canManage($this->user->isLoggedIn(), $this->user->getRoles())
            || $this->database->table('admin_user')->where('id', $adminUserId)->where('status', 'active')->fetch() === null
        ) {
            throw new InvalidArgumentException('Aktivní administrátor s oprávněním ke správě cen nebyl ověřen.');
        }

        $roles = [];
        foreach ($this->database->table('admin_user_role')->where('admin_user_id', $adminUserId)->fetchAll() as $assignment) {
            $role = $this->database->table('admin_role')
                ->where('id', $assignment->admin_role_id)
                ->fetch();

            if ($role !== null && is_string($role->code)) {
                $roles[] = $role->code;
            }
        }

        if (!$this->pricingPermissionResolver->canManage(true, $roles)) {
            throw new InvalidArgumentException('Administrátor nemá oprávnění spravovat ceny.');
        }
    }

    private function validateNote(?string $note): ?string
    {
        if ($note === null) {
            return null;
        }

        $note = trim($note);
        if ($note === '' || mb_strlen($note) > 500) {
            throw new InvalidArgumentException('Poznámka ke změně musí mít 1 až 500 znaků.');
        }

        return $note;
    }

    private function readInteger(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (!is_string($value) || preg_match('/^-?\\d+$/D', $value) !== 1) {
            throw new UnexpectedValueException('Cenový záznam obsahuje neplatnou celočíselnou částku.');
        }

        $parsed = filter_var($value, FILTER_VALIDATE_INT);
        if (!is_int($parsed)) {
            throw new UnexpectedValueException('Cenová částka je mimo podporovaný celočíselný rozsah.');
        }

        return $parsed;
    }

    private function readBoolean(mixed $value): bool
    {
        if ($value === true || $value === 1 || $value === '1') {
            return true;
        }

        if ($value === false || $value === 0 || $value === '0') {
            return false;
        }

        throw new UnexpectedValueException('Cenový záznam obsahuje neplatný příznak tax_included.');
    }
}
