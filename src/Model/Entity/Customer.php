<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Validation\PasswordPolicy;
use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\ORM\Entity;
use InvalidArgumentException;

class Customer extends Entity
{
    protected array $_accessible = [
        'email' => true,
        'first_name' => true,
        'last_name' => true,
        'phone' => true,
        'address_line_1' => true,
        'address_line_2' => true,
        'city' => true,
        'state_province' => true,
        'postal_code' => true,
        'country_code' => true,
        'password' => true,
        'password_confirmation' => true,
    ];

    protected array $_hidden = ['password_hash'];

    /** Normalise customer emails before validation and persistence. */
    protected function _setEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /** Hash virtual password values before persistence. */
    protected function _setPassword(string $password): string
    {
        if ($password !== '') {
            if (!PasswordPolicy::isHashable($password)) {
                throw new InvalidArgumentException('Password must contain at most 72 bytes and no null characters.');
            }
            $this->set('password_hash', (new DefaultPasswordHasher())->hash($password));
        }

        return $password;
    }
}
