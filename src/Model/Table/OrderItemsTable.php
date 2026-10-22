<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class OrderItemsTable extends Table
{
    /** Configure order and product associations. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('order_items');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Orders');
        $this->belongsTo('Products');
    }

    /** Validate purchased product snapshots. */
    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->integer('order_id')->greaterThan('order_id', 0)
            ->integer('product_id')->greaterThan('product_id', 0)
            ->integer('quantity')->greaterThan('quantity', 0)
            ->scalar('product_name')->allowEmptyString('product_name')->maxLength('product_name', 180)
            ->decimal('unit_price')->greaterThan('unit_price', 0);
    }

    /** Enforce order and product references. */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['order_id'], 'Orders'), ['errorField' => 'order_id']);
        $rules->add($rules->existsIn(['product_id'], 'Products'), ['errorField' => 'product_id']);

        return $rules;
    }
}
