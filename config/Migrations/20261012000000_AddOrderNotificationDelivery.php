<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddOrderNotificationDelivery extends BaseMigration
{
    /** Existing history must not unexpectedly generate customer email. */
    public function change(): void
    {
        $this->table('order_updates')
            ->addColumn('email_required', 'boolean', ['default' => false])
            ->addColumn('email_sent_at', 'datetime', ['null' => true])
            ->addColumn('email_sending_at', 'datetime', ['null' => true])
            ->update();
    }
}
