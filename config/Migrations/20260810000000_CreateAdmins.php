<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateAdmins extends BaseMigration
{
    public function change(): void
    {
        $this->table('admins')
            ->addColumn('email', 'string', ['limit' => 255])
            ->addColumn('password_hash', 'string', ['limit' => 255])
            ->addColumn('display_name', 'string', ['limit' => 100])
            ->addColumn('active', 'boolean', ['default' => true])
            ->addTimestamps()
            ->addIndex(['email'], ['unique' => true])
            ->create();
    }
}
