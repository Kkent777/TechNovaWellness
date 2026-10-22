<?php
declare(strict_types=1);

namespace App\Model\Table;

use ArrayObject;
use Cake\Event\EventInterface;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class CustomerAddressesTable extends Table
{
    public const FIELDS = ['first_name', 'last_name', 'phone', 'address_line_1', 'address_line_2',
        'city', 'state_province', 'postal_code', 'country_code'];

    /** Each address belongs to exactly one customer. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('customer_addresses');
        $this->setPrimaryKey('id');
        $this->setDisplayField('label');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Customers');
    }

    /** Reuse the existing contact/address normalization rules. */
    public function beforeMarshal(EventInterface $event, ArrayObject $data, ArrayObject $options): void
    {
        $this->Customers->beforeMarshal($event, $data, $options);
        if (isset($data['label']) && is_string($data['label'])) {
            $data['label'] = trim($data['label'], ' ');
        }
        if (!isset($data['label']) || $data['label'] === '') {
            $data['label'] = 'Saved address';
        }
    }

    /** Apply the same shipping requirements for saved and legacy address data. */
    public function validationDefault(Validator $validator): Validator
    {
        return $this->Customers->validationShipping($validator)
            ->scalar('label')->notEmptyString('label')->maxLength('label', 50)
            ->add('label', 'noControlCharacters', [
                'rule' => [$this->Customers, 'containsNoControlCharacters'],
                'message' => 'Address name contains invalid characters.',
            ]);
    }

    /** Enforce customer ownership at persistence as well as at the controller. */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['customer_id'], 'Customers'));

        return $rules;
    }
}
