--TEST--
Demo orders cannot emit operational Outbox events or become live orders
--FILE--
<?php

use App\Shared\Application\Outbox\OutboxWriter;
use App\Shared\Application\Transaction\Transaction;
use App\Shared\Domain\PublicId\PublicId;
use Nette\Database\Explorer;
use Tester\Assert;
use Tests\Support\IntegrationTestBootstrap;

$rootDir = dirname(__DIR__, 3);

require $rootDir . '/vendor/autoload.php';
require_once $rootDir . '/tests/Support/IntegrationTestBootstrap.php';

$integration = IntegrationTestBootstrap::boot($rootDir);
$container = $integration->container;

/** @var Explorer $database */
$database = $integration->database;

/** @var Transaction $transaction */
$transaction = $container->getByType(Transaction::class);

/** @var OutboxWriter $writer */
$writer = $container->getByType(OutboxWriter::class);

$pdo = $database->getConnection()->getPdo();
$czechMarketId = (int) $pdo->query(
    "SELECT id FROM sales_market WHERE code = 'CZ'",
)->fetchColumn();
Assert::true($czechMarketId > 0, 'The Czech sales market must exist.');

$demoOrderId = (int) $pdo->query(
    "SELECT id FROM shop_order WHERE order_number = '2026-000003' AND is_demo = 1",
)->fetchColumn();

Assert::true($demoOrderId > 0, 'The demo order must be explicitly classified.');

$liveOrderNumber = 'TEST-DEMO-ISOLATION';
$liveOrderId = 0;
$messageId = null;
// Rollback celého scénáře zachová append-only historii bez mazání pohybů.
$pdo->beginTransaction();

try {
    $liveOrder = $database->table('shop_order')->insert([
        'public_id' => strtoupper(bin2hex(random_bytes(13))),
        'order_number' => $liveOrderNumber,
        'customer_id' => null,
        'email' => 'integration@example.test',
        'status' => 'new',
        'locale' => 'cs',
        'currency' => 'CZK',
        'sales_market_id' => $czechMarketId,
        'prices_include_tax' => 1,
        'subtotal_net_minor' => 0,
        'adjustments_net_minor' => 0,
        'tax_total_minor' => 0,
        'grand_total_minor' => 0,
        'billing_address' => '{}',
        'shipping_address' => '{}',
        'placed_at' => null,
    ]);
    $liveOrderId = (int) $liveOrder->id;

    $demoItem = $database->table('shop_order_item')
        ->where('shop_order_id', $demoOrderId)
        ->order('id ASC')
        ->fetch();
    Assert::notNull($demoItem);
    $demoVariantId = (int) $demoItem->product_variant_id;
    $demoItemId = (int) $demoItem->id;

    // Přímý zápis prodeje se odmítne: prodej smí vzniknout jen ze spotřebované rezervace
    // odpovídající položky skutečné, umístěné objednávky.
    Assert::exception(
        static fn () => $database->table('stock_movement')->insert([
            'product_variant_id' => $demoVariantId,
            'delta' => '-1.000',
            'reason' => 'sale',
            'actor_type' => 'order',
            'admin_user_id' => null,
            'reference_type' => 'shop_order_item',
            'reference_id' => $demoItemId,
            'note' => 'Direct sale bypass must be rejected',
        ]),
        Throwable::class,
    );

    // Demo objednávka nesmí vytvářet skutečný skladový pohyb ani přes order-item vazbu.
    Assert::exception(
        static fn () => $database->table('stock_movement')->insert([
            'product_variant_id' => $demoVariantId,
            'delta' => '-1.000',
            'reason' => 'sale',
            'actor_type' => 'order',
            'admin_user_id' => null,
            'reference_type' => 'shop_order_item',
            'reference_id' => $demoItemId,
            'note' => 'Demo sale must be rejected',
        ]),
        Throwable::class,
    );

    // Běžná objednávka může emitovat událost; její Outbox záznam nese FK.
    $messageId = $transaction->run(
        static fn (): PublicId => $writer->record(
            'order.test.live',
            ['orderId' => $liveOrderId],
            $liveOrderId,
        ),
    );

    $message = $database->table('outbox_message')
        ->where('message_id', $messageId->toString())
        ->fetch();

    Assert::notNull($message);
    Assert::same($liveOrderId, (int) $message->shop_order_id);
    Assert::same('pending', $message->status);

    // Ani dodatečné přesměrování existující zprávy na demo objednávku není možné.
    Assert::exception(
        static fn () => $database->table('outbox_message')
            ->where('message_id', $messageId->toString())
            ->update(['shop_order_id' => $demoOrderId]),
        Throwable::class,
    );

    // Objednávková zpráva nesmí ztratit vazbu na objednávku.
    Assert::exception(
        static fn () => $database->table('outbox_message')
            ->where('message_id', $messageId->toString())
            ->update(['event_name' => 'order.test.missing-link', 'shop_order_id' => null]),
        Throwable::class,
    );

    // Payload nesmí odkazovat na jinou objednávku než chráněný FK.
    Assert::exception(
        static fn () => $transaction->run(
            static fn () => $writer->record(
                'order.test.mismatched-order',
                ['orderId' => $demoOrderId],
                $liveOrderId,
            ),
        ),
        Throwable::class,
    );

    // Demo objednávka nesmí vložit provozní událost do Outboxu.
    Assert::exception(
        static fn () => $transaction->run(
            static fn () => $writer->record(
                'order.test.demo',
                ['orderId' => $demoOrderId],
                $demoOrderId,
            ),
        ),
        Throwable::class,
    );

    // Objednávková událost bez explicitního FK je neplatná.
    Assert::exception(
        static fn () => $transaction->run(
            static fn () => $writer->record('order.test.missing-link', []),
        ),
        Throwable::class,
    );

    // Klasifikaci nelze dodatečně změnit ani u běžné objednávky.
    Assert::exception(
        static fn () => $database->table('shop_order')
            ->where('id', $liveOrderId)
            ->update(['is_demo' => 1]),
        Throwable::class,
    );

    // Demo objednávku nelze převést zpět na běžnou.
    Assert::exception(
        static fn () => $database->table('shop_order')
            ->where('id', $demoOrderId)
            ->update(['is_demo' => 0]),
        Throwable::class,
    );
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

echo "OK\n";
?>
--EXPECT--
OK
