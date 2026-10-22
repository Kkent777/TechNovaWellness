<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreatePasswordResetCodes extends BaseMigration
{
    /** Add recovery challenges without changing existing accounts or reset links. */
    public function change(): void
    {
        $this->table('password_reset_codes')
            ->addColumn('account_id', 'integer')
            ->addColumn('role', 'string', ['limit' => 20])
            ->addColumn('challenge_hash', 'string', ['limit' => 64])
            ->addColumn('code_hash', 'string', ['limit' => 255])
            ->addColumn('proof_hash', 'string', ['limit' => 64, 'null' => true])
            ->addColumn('attempt_count', 'integer', ['default' => 0])
            ->addColumn('expires_at', 'datetime')
            ->addColumn('used_at', 'datetime', ['null' => true])
            ->addIndex(['challenge_hash'], ['unique' => true])
            ->addIndex(['role', 'account_id'])
            ->create();
    }
}
