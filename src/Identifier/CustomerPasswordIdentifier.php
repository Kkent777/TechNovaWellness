<?php
declare(strict_types=1);

namespace App\Identifier;

use ArrayAccess;
use Authentication\Identifier\PasswordIdentifier;

/** Password identifier that canonicalises customer email addresses before lookup. */
class CustomerPasswordIdentifier extends PasswordIdentifier
{
    /** Find an active customer using the canonical email form. */
    protected function _findIdentity(string $identifier): ArrayAccess|array|null
    {
        return parent::_findIdentity(mb_strtolower(trim($identifier)));
    }
}
