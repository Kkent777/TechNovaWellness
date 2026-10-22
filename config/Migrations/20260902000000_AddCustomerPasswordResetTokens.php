<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddCustomerPasswordResetTokens extends BaseMigration
{
    public function up(): void
    {
        $this->table('password_reset_tokens')
            ->changeColumn('admin_id', 'integer', ['null' => true])
            ->addColumn('customer_id', 'integer', ['null' => true, 'after' => 'admin_id'])
            ->addIndex(['customer_id', 'used_at'])
            ->addForeignKey('customer_id', 'customers', 'id', [
                'delete' => 'CASCADE',
                'update' => 'NO_ACTION',
            ])
            ->update();
    }

    public function down(): void
    {
        $this->table('password_reset_tokens')
            ->dropForeignKey('customer_id')
            ->removeIndex(['customer_id', 'used_at'])
            ->removeColumn('customer_id')
            ->changeColumn('admin_id', 'integer', ['null' => false])
            ->update();
    }
}
