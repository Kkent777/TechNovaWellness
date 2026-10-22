<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Validation\PasswordPolicy;
use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\ORM\Entity;
use InvalidArgumentException;

class Admin extends Entity
{
    protected array $_accessible = [
        'email' => true,
        'password' => true,
        'display_name' => true,
    ];

    protected array $_hidden = ['password_hash'];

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
