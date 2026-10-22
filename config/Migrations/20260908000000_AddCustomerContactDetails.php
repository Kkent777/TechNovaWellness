<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddCustomerContactDetails extends BaseMigration
{
    /** Add optional profile columns so existing customer rows remain valid. */
    public function change(): void
    {
        $this->table('customers')
            ->addColumn('first_name', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('last_name', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('phone', 'string', ['limit' => 30, 'null' => true])
            ->addColumn('address_line_1', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('address_line_2', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('city', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('state_province', 'string', ['limit' => 100, 'null' => true])
            ->addColumn('postal_code', 'string', ['limit' => 30, 'null' => true])
            ->addColumn('country_code', 'string', ['limit' => 2, 'null' => true])
            ->update();
    }
}
