<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class SiteContentsTable extends Table
{
    /** Explicit storage and guarded entities for admin-managed content. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('site_contents');
        $this->setEntityClass('App\\Model\\Entity\\SiteContent');
    }
}
