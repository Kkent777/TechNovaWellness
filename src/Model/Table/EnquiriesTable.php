<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\Datasource\EntityInterface;
use Cake\I18n\DateTime;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class EnquiriesTable extends Table
{
    /** Configure the table. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('enquiries');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('ProcessedByAdmins', [
            'className' => 'Admins',
            'foreignKey' => 'processed_by_admin_id',
        ]);
    }

    /** Define public enquiry validation. */
    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->scalar('full_name')->requirePresence('full_name', 'create')->notEmptyString('full_name')
            ->minLength('full_name', 2)->maxLength('full_name', 120)
            ->scalar('email')->email('email')->requirePresence('email', 'create')->notEmptyString('email')
            ->maxLength('email', 255)
            ->scalar('subject')->requirePresence('subject', 'create')->notEmptyString('subject')
            ->minLength('subject', 3)->maxLength('subject', 180)
            ->scalar('message')->requirePresence('message', 'create')->notEmptyString('message')
            ->minLength('message', 10)->maxLength('message', 5000);
    }

    /** Apply safe administration search and status filters. */
    public function findAdminList(SelectQuery $query, string $search = '', string $status = ''): SelectQuery
    {
        if ($search !== '') {
            $term = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(['OR' => [
                'Enquiries.full_name LIKE' => $term,
                'Enquiries.email LIKE' => $term,
                'Enquiries.subject LIKE' => $term,
            ]]);
        }
        if (in_array($status, ['new', 'processed'], true)) {
            $query->where(['Enquiries.status' => $status]);
        }

        return $query->orderByDesc('Enquiries.submitted_at');
    }

    /** Mark an enquiry processed and record its administrator. */
    public function markProcessed(EntityInterface $enquiry, int $adminId): bool
    {
        $enquiry->set('status', 'processed');
        $enquiry->set('processed_at', DateTime::now());
        $enquiry->set('processed_by_admin_id', $adminId);

        return (bool)$this->save($enquiry, ['checkRules' => true]);
    }
}
