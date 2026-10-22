<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

class PasswordResetCodesTable extends Table
{
    /** Recovery rows are written only by the service, never from form data. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('password_reset_codes');
        $this->setPrimaryKey('id');
    }
}
