<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class ContentRevisionsTable extends Table
{
    /** Explicit storage and guarded entities for admin-managed content. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('content_revisions');
        $this->setEntityClass('App\\Model\\Entity\\ContentRevision');
    }
}
