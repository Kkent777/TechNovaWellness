<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddShippingSnapshots extends BaseMigration
{
    /** Add nullable snapshot columns so existing checkout and order rows remain valid. */
    public function change(): void
    {
        $snapshotColumns = [
            'shipping_first_name' => ['type' => 'string', 'options' => ['limit' => 100, 'null' => true]],
            'shipping_last_name' => ['type' => 'string', 'options' => ['limit' => 100, 'null' => true]],
            'shipping_phone' => ['type' => 'string', 'options' => ['limit' => 30, 'null' => true]],
            'shipping_address_line_1' => ['type' => 'string', 'options' => ['limit' => 255, 'null' => true]],
            'shipping_address_line_2' => ['type' => 'string', 'options' => ['limit' => 255, 'null' => true]],
            'shipping_city' => ['type' => 'string', 'options' => ['limit' => 100, 'null' => true]],
            'shipping_state_province' => ['type' => 'string', 'options' => ['limit' => 100, 'null' => true]],
            'shipping_postal_code' => ['type' => 'string', 'options' => ['limit' => 30, 'null' => true]],
            'shipping_country_code' => ['type' => 'string', 'options' => ['limit' => 2, 'null' => true]],
        ];

        foreach (['checkout_sessions', 'orders'] as $tableName) {
            $table = $this->table($tableName);
            foreach ($snapshotColumns as $column => $definition) {
                $table->addColumn($column, $definition['type'], $definition['options']);
            }
            $table->update();
        }
    }
}