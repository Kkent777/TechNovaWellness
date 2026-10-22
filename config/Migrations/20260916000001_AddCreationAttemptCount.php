<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddCreationAttemptCount extends BaseMigration
{
    /** Count uncertain earlier provider requests conservatively. */
    public function up(): void
    {
        $this->table('checkout_sessions')
            ->addColumn('creation_attempts', 'integer', ['default' => 0, 'null' => false])
            ->update();
        // Persisted payloads may already have reached Stripe before this migration.
        $this->execute('UPDATE checkout_sessions SET creation_attempts = 1 WHERE provider_payload IS NOT NULL');
    }

    /** Preserve retry evidence until every checkout is reconciled for rollback. */
    public function down(): void
    {
        $held = $this->fetchRow("SELECT COUNT(*) AS count FROM checkout_sessions WHERE reservation_status = 'held'");
        if ((int)$held['count'] !== 0) {
            throw new RuntimeException('Reconcile active reservations before rolling back commerce.');
        }
        $creating = $this->fetchRow(
            'SELECT COUNT(*) AS count FROM checkout_sessions WHERE stripe_checkout_session_id IS NULL',
        );
        if ((int)$creating['count'] !== 0) {
            throw new RuntimeException('Archive sessionless checkout records before rolling back commerce.');
        }
        $unfinished = $this->fetchRow(
            'SELECT COUNT(*) AS count FROM checkout_sessions '
            . "WHERE status IN ('creating', 'open', 'processing', 'review')",
        );
        if ((int)$unfinished['count'] !== 0) {
            throw new RuntimeException('Reconcile unfinished checkout sessions before rolling back commerce.');
        }
        $this->table('checkout_sessions')->removeColumn('creation_attempts')->update();
    }
}
