<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class ProductReviewsTable extends Table
{
    /** Configure review ownership, purchase evidence and moderation identity. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('product_reviews');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Customers');
        $this->belongsTo('Products');
        $this->belongsTo('OrderItems');
        $this->belongsTo('Admins', ['foreignKey' => 'moderated_by_admin_id']);
    }

    /** Restrict stored review content and moderation states. */
    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->integer('customer_id')->greaterThan('customer_id', 0)
            ->integer('product_id')->greaterThan('product_id', 0)
            ->integer('order_item_id')->greaterThan('order_item_id', 0)
            ->integer('rating')->requirePresence('rating', 'create')->notEmptyString('rating')
            ->greaterThanOrEqual('rating', 1)->lessThanOrEqual('rating', 5)
            ->scalar('body')->allowEmptyString('body')->maxLength('body', 2000)
            ->inList('status', ['pending', 'approved', 'hidden'])
            ->integer('moderation_version')->greaterThanOrEqual('moderation_version', 0);
    }

    /** A customer can review each product only once. */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['customer_id'], 'Customers'), ['errorField' => 'customer_id']);
        $rules->add($rules->existsIn(['product_id'], 'Products'), ['errorField' => 'product_id']);
        $rules->add($rules->existsIn(['order_item_id'], 'OrderItems'), ['errorField' => 'order_item_id']);
        $rules->add($rules->isUnique(['customer_id', 'product_id']), ['errorField' => 'product_id']);

        return $rules;
    }
}
