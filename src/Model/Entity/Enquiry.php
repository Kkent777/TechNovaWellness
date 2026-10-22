<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Enquiry extends Entity
{
    protected array $_accessible = [
        'full_name' => true,
        'email' => true,
        'subject' => true,
        'message' => true,
    ];
}
