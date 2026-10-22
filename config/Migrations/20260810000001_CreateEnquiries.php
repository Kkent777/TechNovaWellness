<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateEnquiries extends BaseMigration
{
    public function change(): void
    {
        $this->table('enquiries')
            ->addColumn('full_name', 'string', ['limit' => 120])
            ->addColumn('email', 'string', ['limit' => 255])
            ->addColumn('subject', 'string', ['limit' => 180])
            ->addColumn('message', 'text')
            ->addColumn('status', 'string', ['default' => 'new', 'limit' => 20])
            ->addColumn('submitted_at', 'datetime')
            ->addColumn('processed_at', 'datetime', ['null' => true])
            ->addColumn('processed_by_admin_id', 'integer', ['null' => true])
            ->addTimestamps()
            ->addIndex(['status'])
            ->addIndex(['submitted_at'])
            ->addForeignKey('processed_by_admin_id', 'admins', 'id', [
                'delete' => 'SET_NULL',
                'update' => 'NO_ACTION',
            ])
            ->create();
    }
}
