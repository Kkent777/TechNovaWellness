<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddCustomerFeedback extends BaseMigration
{
    /** Add feedback storage without modifying public enquiries. */
    public function up(): void
    {
        $this->table('customer_feedback')
            ->addColumn('customer_id', 'integer')
            ->addColumn('category', 'string', ['limit' => 20])
            ->addColumn('subject', 'string', ['limit' => 180])
            ->addColumn('body', 'text')
            ->addColumn('status', 'string', ['limit' => 20, 'default' => 'pending'])
            ->addColumn('handling_note', 'text', ['null' => true])
            ->addColumn('handled_by_admin_id', 'integer', ['null' => true])
            ->addColumn('handled_at', 'datetime', ['null' => true])
            ->addColumn('version', 'integer', ['default' => 0])
            ->addColumn('created', 'datetime')
            ->addColumn('modified', 'datetime')
            ->addIndex(['customer_id', 'created'])
            ->addIndex(['status', 'created'])
            ->addForeignKey('customer_id', 'customers', 'id', ['delete' => 'RESTRICT'])
            ->addForeignKey('handled_by_admin_id', 'admins', 'id', ['delete' => 'RESTRICT'])
            ->create();
    }

    /** Refuse to discard customer submissions during rollback. */
    public function down(): void
    {
        $row = $this->fetchRow('SELECT COUNT(*) AS total FROM customer_feedback');
        if ((int)$row['total'] > 0) {
            throw new RuntimeException('Archive customer feedback before rolling back this migration.');
        }
        $this->table('customer_feedback')->drop()->save();
    }
}
