<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class OrdersTable extends Table
{
    /** Configure customer and order-item associations. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('orders');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Customers');
        $this->hasMany('OrderUpdates', ['sort' => ['OrderUpdates.created' => 'DESC', 'OrderUpdates.id' => 'DESC']]);
        $this->hasMany('OrderItems', ['dependent' => true]);
    }

    /** Validate confirmed paid orders. */
    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->integer('customer_id')->greaterThan('customer_id', 0)
            ->decimal('total_amount')->greaterThan('total_amount', 0)
            ->inList('payment_status', ['paid'])
            ->scalar('stripe_checkout_session_id')
            ->notEmptyString('stripe_checkout_session_id')
            ->maxLength('stripe_checkout_session_id', 255)
            ->scalar('shipping_first_name')
            ->requirePresence('shipping_first_name', 'create')->notEmptyString('shipping_first_name')
            ->scalar('shipping_last_name')
            ->requirePresence('shipping_last_name', 'create')->notEmptyString('shipping_last_name')
            ->scalar('shipping_phone')
            ->requirePresence('shipping_phone', 'create')->notEmptyString('shipping_phone')
            ->scalar('shipping_address_line_1')
            ->requirePresence('shipping_address_line_1', 'create')->notEmptyString('shipping_address_line_1')
            ->scalar('shipping_address_line_2')->allowEmptyString('shipping_address_line_2')
            ->scalar('shipping_city')->requirePresence('shipping_city', 'create')->notEmptyString('shipping_city')
            ->scalar('shipping_state_province')
            ->requirePresence('shipping_state_province', 'create')->notEmptyString('shipping_state_province')
            ->scalar('shipping_postal_code')
            ->requirePresence('shipping_postal_code', 'create')->notEmptyString('shipping_postal_code')
            ->scalar('shipping_country_code')
            ->requirePresence('shipping_country_code', 'create')
            ->regex('shipping_country_code', '/^[A-Z]{2}$/');
    }

    /** Enforce customer ownership and Stripe-session idempotency. */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['customer_id'], 'Customers'), ['errorField' => 'customer_id']);
        $rules->add($rules->isUnique(['stripe_checkout_session_id']), [
            'errorField' => 'stripe_checkout_session_id',
        ]);

        return $rules;
    }
}
