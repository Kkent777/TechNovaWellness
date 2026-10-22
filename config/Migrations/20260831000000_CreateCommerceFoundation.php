<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateCommerceFoundation extends BaseMigration
{
    /** Create the minimum reversible Iteration 1 commerce schema. */
    public function change(): void
    {
        $this->table('customers')
            ->addColumn('email', 'string', ['limit' => 255])
            ->addColumn('password_hash', 'string', ['limit' => 255])
            ->addColumn('active', 'boolean', ['default' => true])
            ->addTimestamps()
            ->addIndex(['email'], ['unique' => true])
            ->create();

        $this->table('products')
            ->addColumn('name', 'string', ['limit' => 180])
            ->addColumn('short_description', 'text', ['null' => true])
            ->addColumn('description', 'text')
            ->addColumn('price', 'decimal', ['precision' => 10, 'scale' => 2])
            ->addColumn('image_path', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('stock_quantity', 'integer', ['default' => 0])
            ->addColumn('status', 'string', ['limit' => 20, 'default' => 'active'])
            ->addTimestamps()
            ->addIndex(['status'])
            ->create();

        $this->table('checkout_sessions')
            ->addColumn('customer_id', 'integer')
            ->addColumn('stripe_checkout_session_id', 'string', ['limit' => 255])
            ->addColumn('cart_json', 'text')
            ->addColumn('total_amount', 'decimal', ['precision' => 10, 'scale' => 2])
            ->addColumn('completed_at', 'datetime', ['null' => true])
            ->addTimestamps()
            ->addIndex(['stripe_checkout_session_id'], ['unique' => true])
            ->addForeignKey('customer_id', 'customers', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'NO_ACTION',
            ])
            ->create();

        $this->table('orders')
            ->addColumn('customer_id', 'integer')
            ->addColumn('total_amount', 'decimal', ['precision' => 10, 'scale' => 2])
            ->addColumn('payment_status', 'string', ['limit' => 30, 'default' => 'pending'])
            ->addColumn('stripe_checkout_session_id', 'string', ['limit' => 255, 'null' => true])
            ->addTimestamps()
            ->addIndex(['stripe_checkout_session_id'], ['unique' => true])
            ->addForeignKey('customer_id', 'customers', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'NO_ACTION',
            ])
            ->create();

        $this->table('order_items')
            ->addColumn('order_id', 'integer')
            ->addColumn('product_id', 'integer')
            ->addColumn('quantity', 'integer')
            ->addColumn('unit_price', 'decimal', ['precision' => 10, 'scale' => 2])
            ->addTimestamps()
            ->addForeignKey('order_id', 'orders', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
            ])
            ->addForeignKey('product_id', 'products', 'id', [
                'delete' => 'RESTRICT',
                'update' => 'NO_ACTION',
            ])
            ->create();
    }
}
