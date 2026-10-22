<?php
declare(strict_types=1);

namespace App\Model\Table;

use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Table;
use RuntimeException;

class InventoryAdjustmentsTable extends Table
{
    /** Connect immutable history to its product and administrator. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('inventory_adjustments');
        $this->setPrimaryKey('id');
        $this->belongsTo('Products');
        $this->belongsTo('Admins');
    }

    /** Existing audit events cannot be revised. */
    public function beforeSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        if (!$entity->isNew()) {
            throw new RuntimeException('Inventory adjustment history is immutable.');
        }
    }

    /** Keep audit history until a deliberate, separately reviewed archive. */
    public function beforeDelete(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        throw new RuntimeException('Inventory adjustment history is immutable.');
    }
}
