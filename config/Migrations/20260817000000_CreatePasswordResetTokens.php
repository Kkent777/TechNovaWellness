<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreatePasswordResetTokens extends BaseMigration
{
    public function change(): void
    {
        $this->table('password_reset_tokens')
            ->addColumn('admin_id', 'integer')
            ->addColumn('token_hash', 'string', ['limit' => 64])
            ->addColumn('expires_at', 'datetime')
            ->addColumn('used_at', 'datetime', ['null' => true])
            ->addTimestamps()
            ->addIndex(['token_hash'], ['unique' => true])
            ->addIndex(['admin_id', 'used_at'])
            ->addForeignKey('admin_id', 'admins', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->create();
    }
}
