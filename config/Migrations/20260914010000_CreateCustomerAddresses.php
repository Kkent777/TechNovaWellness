<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateCustomerAddresses extends BaseMigration
{
    /** Keep existing delivery data while introducing a customer-owned address book. */
    public function up(): void
    {
        $table = $this->table('customer_addresses')
            ->addColumn('customer_id', 'integer')
            ->addColumn('label', 'string', ['limit' => 50, 'default' => 'Saved address']);
        foreach (['first_name', 'last_name', 'city', 'state_province'] as $field) {
            $table->addColumn($field, 'string', ['limit' => 100, 'null' => true]);
        }
        foreach (['address_line_1', 'address_line_2'] as $field) {
            $table->addColumn($field, 'string', ['limit' => 255, 'null' => true]);
        }
        $table->addColumn('phone', 'string', ['limit' => 30, 'null' => true])
            ->addColumn('postal_code', 'string', ['limit' => 30, 'null' => true])
            ->addColumn('country_code', 'string', ['limit' => 2, 'null' => true])
            ->addTimestamps('created', 'modified')
            ->addIndex(['customer_id'])
            ->addForeignKey('customer_id', 'customers', 'id', ['delete' => 'CASCADE'])
            ->create();
        $this->table('customers')
            ->addColumn('selected_shipping_address_id', 'integer', ['null' => true])
            ->update();

        // Preserve even incomplete legacy details so the customer can finish them later.
        $fields = 'first_name, last_name, phone, address_line_1, address_line_2, '
            . 'city, state_province, postal_code, country_code';
        $this->execute('INSERT INTO customer_addresses (customer_id, label, ' . $fields . ', created, modified) '
            . "SELECT id, 'Saved address', " . $fields . ', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP FROM customers '
            . "WHERE COALESCE(address_line_1, '') <> '' OR COALESCE(first_name, '') <> '' "
            . "OR COALESCE(phone, '') <> ''");
        $this->execute('UPDATE customers SET selected_shipping_address_id = '
            . '(SELECT MIN(id) FROM customer_addresses WHERE customer_addresses.customer_id = customers.id)');
    }

    /** Legacy customer fields retain the last selected details when rolling back. */
    public function down(): void
    {
        $this->table('customers')->removeColumn('selected_shipping_address_id')->update();
        $this->table('customer_addresses')->drop()->save();
    }
}
