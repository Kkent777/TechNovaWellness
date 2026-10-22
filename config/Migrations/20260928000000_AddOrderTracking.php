<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddOrderTracking extends BaseMigration
{
    /** Preserve purchase snapshots and avoid inventing progress for historical orders. */
    public function up(): void
    {
        $this->table('orders')
            ->addColumn('fulfilment_status', 'string', ['limit' => 20, 'default' => 'processing'])
            ->addColumn('carrier', 'string', ['limit' => 80, 'null' => true])
            ->addColumn('tracking_number', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('tracking_updated_at', 'datetime', ['null' => true])
            ->addColumn('tracking_version', 'integer', ['default' => 0])
            ->addIndex(['fulfilment_status', 'created'])
            ->update();
        $this->execute("UPDATE orders SET fulfilment_status = 'unconfirmed'");
        $this->table('order_updates')
            ->addColumn('order_id', 'integer')
            ->addColumn('admin_id', 'integer')
            ->addColumn('fulfilment_status', 'string', ['limit' => 20])
            ->addColumn('carrier', 'string', ['limit' => 80, 'null' => true])
            ->addColumn('tracking_number', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('created', 'datetime')
            ->addIndex(['order_id', 'created'])
            ->addForeignKey('order_id', 'orders', 'id', ['delete' => 'RESTRICT'])
            ->addForeignKey('admin_id', 'admins', 'id', ['delete' => 'RESTRICT'])
            ->create();
    }

    /** Roll back only before tracking records have been written; preserve operational history. */
    public function down(): void
    {
        if ($this->hasTable('order_updates')) {
            $row = $this->fetchRow('SELECT COUNT(*) AS count FROM order_updates');
            if ((int)$row['count'] > 0) {
                throw new RuntimeException('Archive order tracking history before rolling back this migration.');
            }
        }
        $orders = $this->table('orders');
        $changes = [];
        foreach ($this->fetchAll('SHOW INDEX FROM `orders`') as $index) {
            if ($index['Column_name'] === 'fulfilment_status') {
                $changes[] = 'DROP INDEX `' . str_replace('`', '``', $index['Key_name']) . '`';
            }
        }
        $trackingColumns = [
            'fulfilment_status', 'carrier', 'tracking_number', 'tracking_updated_at', 'tracking_version',
        ];
        foreach ($trackingColumns as $column) {
            if ($orders->hasColumn($column)) {
                $changes[] = 'DROP COLUMN `' . $column . '`';
            }
        }
        if ($changes) {
            // Rebuild to discard instant-column metadata accumulated by repeated upgrade/rollback.
            // Keep index/column removal in one DDL statement, before dropping the empty history table.
            $this->execute('ALTER TABLE `orders` ' . implode(', ', $changes) . ', ALGORITHM=COPY');
        }
        // A retry also finishes an older rollback that already removed its empty table or index.
        if ($this->hasTable('order_updates')) {
            $this->table('order_updates')->drop()->save();
        }
    }
}
