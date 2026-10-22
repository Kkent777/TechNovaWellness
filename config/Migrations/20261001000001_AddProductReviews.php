<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddProductReviews extends BaseMigration
{
    public function up(): void
    {
        $this->table('product_reviews')
            ->addColumn('customer_id', 'integer')
            ->addColumn('product_id', 'integer')
            ->addColumn('order_item_id', 'integer')
            ->addColumn('rating', 'integer')
            ->addColumn('body', 'text')
            ->addColumn('status', 'string', ['limit' => 20, 'default' => 'pending'])
            ->addColumn('moderation_version', 'integer', ['default' => 0])
            ->addColumn('moderated_by_admin_id', 'integer', ['null' => true])
            ->addColumn('moderated_at', 'datetime', ['null' => true])
            ->addColumn('created', 'datetime')
            ->addColumn('modified', 'datetime')
            ->addIndex(['customer_id', 'product_id'], ['unique' => true])
            ->addIndex(['product_id', 'status', 'created'])
            ->addIndex(['status', 'created'])
            ->addForeignKey('customer_id', 'customers', 'id', ['delete' => 'RESTRICT'])
            ->addForeignKey('product_id', 'products', 'id', ['delete' => 'RESTRICT'])
            ->addForeignKey('order_item_id', 'order_items', 'id', ['delete' => 'RESTRICT'])
            ->addForeignKey('moderated_by_admin_id', 'admins', 'id', ['delete' => 'RESTRICT'])
            ->create();
    }

    public function down(): void
    {
        $row = $this->fetchRow('SELECT COUNT(*) AS count FROM product_reviews');
        if ((int)$row['count'] > 0) {
            throw new RuntimeException('Archive product reviews before rolling back this migration.');
        }
        $this->table('product_reviews')->drop()->save();
    }
}
