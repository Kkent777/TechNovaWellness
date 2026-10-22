<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Validation\PasswordPolicy;
use ArrayObject;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class CustomersTable extends Table
{
    public const DUPLICATE_EMAIL_MESSAGE = 'This email is already registered. Please log in or reset your password.';

    /** Configure the customer table. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('customers');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->hasMany('Orders');
        $this->hasMany('CustomerAddresses');
    }

    /** Normalise login identifiers before validation. */
    public function beforeMarshal(EventInterface $event, ArrayObject $data, ArrayObject $options): void
    {
        $trimmedFields = [
            'first_name', 'last_name', 'phone', 'address_line_1', 'address_line_2',
            'city', 'state_province', 'postal_code', 'country_code',
        ];
        foreach ($trimmedFields as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                // Keep control characters available to validation; only strip ordinary spaces.
                $data[$field] = trim($data[$field], " \x20");
            }
        }
        if (isset($data['country_code']) && is_string($data['country_code'])) {
            $data['country_code'] = mb_strtoupper($data['country_code']);
        }
        if (isset($data['email']) && is_string($data['email'])) {
            $data['email'] = mb_strtolower(trim($data['email']));
        }
    }

    /** Validate customer registration data. */
    public function validationDefault(Validator $validator): Validator
    {
        $validator = $this->validationPasswordReset($validator);

        return $validator
            ->scalar('email')->email('email')->requirePresence('email', 'create')->notEmptyString('email')
            ->maxLength('email', 255)
            ->requirePresence('password', 'create')
            ->scalar('password_confirmation')->requirePresence('password_confirmation', 'create')
            ->notEmptyString('password_confirmation')
            ->sameAs('password_confirmation', 'password', 'Passwords must match.');
    }

    /** Validate only the password when recovering an existing account. */
    public function validationPasswordReset(Validator $validator): Validator
    {
        return PasswordPolicy::apply($validator);
    }

    /** Shipping is collected after registration, with full server-side validation. */
    public function validationShipping(Validator $validator): Validator
    {
        return $validator
            ->scalar('first_name')->requirePresence('first_name', 'create')->notEmptyString('first_name')
            ->maxLength('first_name', 100)->add('first_name', 'noControlCharacters', [
                'rule' => [$this, 'containsNoControlCharacters'],
                'message' => 'First name contains invalid characters.',
            ])
            ->scalar('last_name')->requirePresence('last_name', 'create')->notEmptyString('last_name')
            ->maxLength('last_name', 100)->add('last_name', 'noControlCharacters', [
                'rule' => [$this, 'containsNoControlCharacters'],
                'message' => 'Last name contains invalid characters.',
            ])
            ->scalar('phone')->requirePresence('phone', 'create')->notEmptyString('phone')
            ->maxLength('phone', 30)->add('phone', 'international', [
                'rule' => [$this, 'isInternationalPhone'],
                'message' => 'Enter a valid international phone number.',
            ])
            ->scalar('address_line_1')->requirePresence('address_line_1', 'create')->notEmptyString('address_line_1')
            ->maxLength('address_line_1', 255)->add('address_line_1', 'noControlCharacters', [
                'rule' => [$this, 'containsNoControlCharacters'],
                'message' => 'Address contains invalid characters.',
            ])
            ->scalar('address_line_2')->allowEmptyString('address_line_2')->maxLength('address_line_2', 255)
            ->add('address_line_2', 'noControlCharacters', [
                'rule' => [$this, 'containsNoControlCharacters'],
                'message' => 'Address contains invalid characters.',
            ])
            ->scalar('city')->requirePresence('city', 'create')->notEmptyString('city')
            ->maxLength('city', 100)->add('city', 'noControlCharacters', [
                'rule' => [$this, 'containsNoControlCharacters'],
                'message' => 'City contains invalid characters.',
            ])
            ->scalar('state_province')->requirePresence('state_province', 'create')->notEmptyString('state_province')
            ->maxLength('state_province', 100)->add('state_province', 'noControlCharacters', [
                'rule' => [$this, 'containsNoControlCharacters'],
                'message' => 'State or province contains invalid characters.',
            ])
            ->scalar('postal_code')->requirePresence('postal_code', 'create')->notEmptyString('postal_code')
            ->maxLength('postal_code', 30)->add('postal_code', 'noControlCharacters', [
                'rule' => [$this, 'containsNoControlCharacters'],
                'message' => 'Postal code contains invalid characters.',
            ])
            ->scalar('country_code')->requirePresence('country_code', 'create')->notEmptyString('country_code')
            ->regex('country_code', '/^[A-Z]{2}$/', 'Select a valid country.');
    }

    /** Reject line breaks and other non-printing characters in profile text. */
    public function containsNoControlCharacters(mixed $value): bool
    {
        return is_string($value) && preg_match('/[\x00-\x1F\x7F]/u', $value) !== 1;
    }

    /** Accept common international phone punctuation while requiring enough digits. */
    public function isInternationalPhone(mixed $value): bool
    {
        return is_string($value)
            && strlen($value) <= 30
            && preg_match('/\A[+0-9(). -]+\z/', $value) === 1
            && preg_match_all('/[0-9]/', $value) >= 7
            && preg_match_all('/[0-9]/', $value) <= 15;
    }

    /** Enforce unique login identifiers. */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['email']), ['errorField' => 'email', 'message' => self::DUPLICATE_EMAIL_MESSAGE]);

        return $rules;
    }

    /** Restrict authentication to active customers. */
    public function findActive(SelectQuery $query): SelectQuery
    {
        return $query->where(['Customers.active' => true]);
    }
}
