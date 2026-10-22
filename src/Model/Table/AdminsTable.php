<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Validation\PasswordPolicy;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class AdminsTable extends Table
{
    /** Configure the table. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('admins');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->hasMany('ProcessedEnquiries', [
            'className' => 'Enquiries',
            'foreignKey' => 'processed_by_admin_id',
        ]);
    }

    /** Define administrator validation. */
    public function validationDefault(Validator $validator): Validator
    {
        return PasswordPolicy::apply($validator)
            ->email('email')
            ->requirePresence('email', 'create')->notEmptyString('email')->maxLength('email', 255)
            ->scalar('display_name')
            ->requirePresence('display_name', 'create')->notEmptyString('display_name')
            ->maxLength('display_name', 100)
            ->requirePresence('password', 'create');
    }

    /** Keep recovery validation independent of administrator profile fields. */
    public function validationPasswordReset(Validator $validator): Validator
    {
        return PasswordPolicy::apply($validator);
    }

    /** Define application rules. */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['email']), ['errorField' => 'email']);

        return $rules;
    }

    /** Restrict authentication lookups to active administrators. */
    public function findActive(SelectQuery $query): SelectQuery
    {
        return $query->where(['Admins.active' => true]);
    }
}
