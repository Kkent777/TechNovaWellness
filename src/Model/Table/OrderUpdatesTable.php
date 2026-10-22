<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class OrderUpdatesTable extends Table
{
    /** History is inserted explicitly inside the tracking service transaction. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('order_updates');
        $this->setPrimaryKey('id');
        $this->belongsTo('Orders');
        $this->belongsTo('Admins');
    }
}
