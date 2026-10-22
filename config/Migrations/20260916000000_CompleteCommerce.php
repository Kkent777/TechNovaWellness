<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CompleteCommerce extends BaseMigration
{
    /** Add checkout coordination and immutable purchase snapshots. */
    public function up(): void
    {
        $this->table('products')->addColumn('reserved_quantity', 'integer', ['default' => 0])->update();
        $this->table('checkout_sessions')
            ->changeColumn('stripe_checkout_session_id', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('request_key', 'string', ['limit' => 36, 'null' => true])
            ->addColumn('status', 'string', ['limit' => 20, 'default' => 'review'])
            ->addColumn('reservation_status', 'string', ['limit' => 20, 'default' => 'none'])
            ->addColumn('active_customer_id', 'integer', ['null' => true])
            ->addColumn('expires_at', 'datetime', ['null' => true])
            ->addColumn('checkout_url', 'string', ['limit' => 2048, 'null' => true])
            ->addColumn('provider_payload', 'text', ['null' => true])
            ->addColumn('subtotal_amount', 'decimal', ['precision' => 10, 'scale' => 2, 'default' => 0])
            ->addColumn('shipping_amount', 'decimal', ['precision' => 10, 'scale' => 2, 'default' => 0])
            ->addColumn('currency', 'string', ['limit' => 3, 'default' => 'aud'])
            ->addColumn('failure_code', 'string', ['limit' => 40, 'null' => true])
            ->addIndex(['request_key'], ['unique' => true])
            ->addIndex(['active_customer_id'], ['unique' => true])
            ->addIndex(['status', 'expires_at'])
            ->update();
        $this->table('orders')
            ->addColumn('subtotal_amount', 'decimal', ['precision' => 10, 'scale' => 2, 'default' => 0])
            ->addColumn('shipping_amount', 'decimal', ['precision' => 10, 'scale' => 2, 'default' => 0])
            ->addColumn('currency', 'string', ['limit' => 3, 'default' => 'aud'])->update();
        $this->table('order_items')->addColumn('product_name', 'string', ['limit' => 180, 'null' => true])->update();
        $this->execute('UPDATE checkout_sessions SET subtotal_amount = total_amount, '
            . "status = CASE WHEN completed_at IS NULL THEN 'review' ELSE 'fulfilled' END, "
            . "failure_code = CASE WHEN completed_at IS NULL THEN 'legacy_pending' ELSE NULL END");
        $this->execute('UPDATE orders SET subtotal_amount = total_amount');
        // Only original checkout snapshots qualify as historical names.
        $rows = $this->fetchAll('SELECT o.id, c.cart_json FROM orders o INNER JOIN checkout_sessions c '
            . 'ON c.stripe_checkout_session_id = o.stripe_checkout_session_id');
        $connection = $this->getAdapter()->getConnection();
        foreach ($rows as $row) {
            $lines = json_decode((string)$row['cart_json'], true);
            if (!is_array($lines)) {
                continue;
            }
            foreach ($lines as $line) {
                if (is_array($line) && is_string($line['name'] ?? null) && mb_strlen($line['name']) <= 180) {
                    $connection->execute('UPDATE order_items SET product_name = :name '
                        . 'WHERE order_id = :order_id AND product_id = :product_id', [
                        'name' => $line['name'], 'order_id' => $row['id'], 'product_id' => (int)($line['id'] ?? 0),
                    ]);
                }
            }
        }
    }

    /** Refuse unresolved checkout rollback before removing purchase fields. */
    public function down(): void
    {
        $held = $this->fetchRow("SELECT COUNT(*) AS count FROM checkout_sessions WHERE reservation_status = 'held'");
        if ((int)$held['count'] !== 0) {
            throw new RuntimeException('Reconcile active reservations before rolling back commerce.');
        }
        $creating = $this->fetchRow(
            'SELECT COUNT(*) AS count FROM checkout_sessions WHERE stripe_checkout_session_id IS NULL',
        );
        if ((int)$creating['count'] !== 0) {
            throw new RuntimeException('Archive sessionless checkout records before rolling back commerce.');
        }
        $unfinished = $this->fetchRow(
            'SELECT COUNT(*) AS count FROM checkout_sessions '
            . "WHERE status IN ('creating', 'open', 'processing', 'review')",
        );
        if ((int)$unfinished['count'] !== 0) {
            throw new RuntimeException('Reconcile unfinished checkout sessions before rolling back commerce.');
        }
        $this->table('order_items')->removeColumn('product_name')->update();
        $this->table('orders')->removeColumn('subtotal_amount')->removeColumn('shipping_amount')
            ->removeColumn('currency')->update();
        $table = $this->table('checkout_sessions');
        $table->removeIndex(['request_key'])->removeIndex(['active_customer_id'])
            ->removeIndex(['status', 'expires_at']);
        foreach (
            ['request_key', 'status', 'reservation_status', 'active_customer_id', 'expires_at', 'checkout_url',
            'provider_payload', 'subtotal_amount', 'shipping_amount', 'currency', 'failure_code'] as $field
        ) {
            $table->removeColumn($field);
        }
        $table->changeColumn('stripe_checkout_session_id', 'string', ['limit' => 255, 'null' => false])->update();
        $this->table('products')->removeColumn('reserved_quantity')->update();
    }
}
