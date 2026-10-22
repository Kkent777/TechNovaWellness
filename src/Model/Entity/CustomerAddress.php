<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class CustomerAddress extends Entity
{
    // Identity and ownership are assigned only by the server.
    protected array $_accessible = [
        'label' => true, 'first_name' => true, 'last_name' => true, 'phone' => true,
        'address_line_1' => true, 'address_line_2' => true, 'city' => true,
        'state_province' => true, 'postal_code' => true, 'country_code' => true,
    ];
}
