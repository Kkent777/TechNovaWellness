<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class PasswordResetTokensTable extends Table
{
    /** Configure token ownership and timestamps. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('password_reset_tokens');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Admins', ['foreignKey' => 'admin_id', 'propertyName' => 'admin']);
        $this->belongsTo('Customers', ['foreignKey' => 'customer_id', 'propertyName' => 'customer']);
    }

    /** Validate stored password-reset token data. */
    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->integer('admin_id')->allowEmptyString('admin_id')
            ->integer('customer_id')->allowEmptyString('customer_id')
            ->scalar('token_hash')->requirePresence('token_hash', 'create')->lengthBetween('token_hash', [64, 64])
            ->dateTime('expires_at')->requirePresence('expires_at', 'create')->notEmptyDateTime('expires_at');
    }

    /** Enforce token ownership and hash uniqueness. */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['admin_id'], 'Admins', ['allowNullableNulls' => true]));
        $rules->add($rules->existsIn(['customer_id'], 'Customers', ['allowNullableNulls' => true]));
        $rules->add(function ($entity): bool {
            return ($entity->admin_id !== null) xor ($entity->customer_id !== null);
        }, 'oneOwner', ['errorField' => 'admin_id', 'message' => 'A reset token must have exactly one owner.']);
        $rules->add($rules->isUnique(['token_hash']), ['errorField' => 'token_hash']);

        return $rules;
    }
}
