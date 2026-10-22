<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class ProductsTable extends Table
{
    /** Configure products and order-item associations. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('products');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->hasMany('OrderItems');
    }

    /** Validate persisted product catalogue data. */
    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->scalar('name')->notEmptyString('name')->maxLength('name', 180)
            ->scalar('description')->notEmptyString('description')
            ->decimal('price')->greaterThan('price', 0)
            ->integer('stock_quantity')->greaterThanOrEqual('stock_quantity', 0)
            ->inList('status', ['active', 'inactive']);
    }
}
