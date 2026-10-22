<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class CustomerFeedback extends Entity
{
    protected array $_accessible = [
        'category' => true,
        'subject' => true,
        'body' => true,
    ];
}
