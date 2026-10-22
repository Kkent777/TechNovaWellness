<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddInventoryManagement extends BaseMigration
{
    /** Add stock versioning and immutable adjustment records. */
    public function up(): void
    {
        $this->table('products')
            ->addColumn('inventory_version', 'integer', ['default' => 0])
            ->update();
        $this->table('inventory_adjustments')
            ->addColumn('product_id', 'integer')
            ->addColumn('admin_id', 'integer')
            ->addColumn('quantity_before', 'integer')
            ->addColumn('delta', 'integer')
            ->addColumn('quantity_after', 'integer')
            ->addColumn('reason', 'string', ['limit' => 500])
            ->addColumn('created', 'datetime')
            ->addIndex(['product_id', 'created'])
            ->addForeignKey('product_id', 'products', 'id', ['delete' => 'RESTRICT'])
            ->addForeignKey('admin_id', 'admins', 'id', ['delete' => 'RESTRICT'])
            ->create();
    }

    /** Preserve history unless it has first been archived. */
    public function down(): void
    {
        $row = $this->fetchRow('SELECT COUNT(*) AS count FROM inventory_adjustments');
        if ((int)$row['count'] > 0) {
            throw new RuntimeException('Archive inventory adjustment history before rolling back this migration.');
        }
        $this->table('inventory_adjustments')->drop()->save();
        $this->table('products')->removeColumn('inventory_version')->update();
    }
}
