<?php
declare(strict_types=1);

namespace App\Model\Table;

use ArrayObject;
use Cake\Event\EventInterface;
use Cake\I18n\DateTime;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class CustomerFeedbackTable extends Table
{
    public const CATEGORIES = [
        'website' => 'Website', 'service' => 'Service', 'other' => 'Other',
    ];

    public const STATUSES = [
        'pending' => 'Pending', 'in_progress' => 'In progress', 'resolved' => 'Resolved',
    ];

    /** Configure customer and handling administrator relationships. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('customer_feedback');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Customers', ['foreignKey' => 'customer_id']);
        $this->belongsTo('HandlingAdmins', [
            'className' => 'Admins', 'foreignKey' => 'handled_by_admin_id',
        ]);
    }

    /** Trim public fields before checking lengths. */
    public function beforeMarshal(EventInterface $event, ArrayObject $data, ArrayObject $options): void
    {
        foreach (['category', 'subject', 'body'] as $field) {
            if (isset($data[$field]) && is_string($data[$field])) {
                $data[$field] = trim($data[$field]);
            }
        }
    }

    /** Validate customer-supplied fields and reject nested values. */
    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->scalar('category')->requirePresence('category', 'create')->notEmptyString('category')
            ->inList('category', array_keys(self::CATEGORIES))
            ->scalar('subject')->requirePresence('subject', 'create')->notEmptyString('subject')
            ->minLength('subject', 3)->maxLength('subject', 180)
            ->add('subject', 'printable', [
                'rule' => static fn($value): bool => is_string($value)
                    && preg_match('/[\x00-\x1F\x7F]/u', $value) === 0,
            ])
            ->scalar('body')->requirePresence('body', 'create')->notEmptyString('body')
            ->minLength('body', 10)->maxLength('body', 5000)
            ->add('body', 'printable', [
                'rule' => static fn($value): bool => is_string($value)
                    && preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $value) === 0,
            ]);
    }

    /** Update status and private note only if the version shown to the administrator is current. */
    public function updateHandling(int $id, int $adminId, string $status, string $note, int $version): bool
    {
        if (
            !isset(self::STATUSES[$status]) || mb_strlen($note) > 2000 || $version < 0
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $note) !== 0
        ) {
            return false;
        }

        return $this->updateAll([
            'status' => $status,
            'handling_note' => $note === '' ? null : $note,
            'handled_by_admin_id' => $adminId,
            'handled_at' => DateTime::now(),
            'version' => $version + 1,
            'modified' => DateTime::now(),
        ], ['id' => $id, 'version' => $version]) === 1;
    }
}
