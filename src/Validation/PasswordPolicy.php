<?php
declare(strict_types=1);

namespace App\Validation;

use Cake\Validation\Validator;

class PasswordPolicy
{
    public const MAX_BYTES = 72;

    public const MESSAGE = 'Use 12 or more characters, up to 72 bytes, including an uppercase letter, '
        . 'a lowercase letter, a number and a symbol. Some characters use multiple bytes. '
        . 'Null characters are not allowed.';

    /** One policy shared by registration and account recovery. */
    public static function apply(Validator $validator): Validator
    {
        return $validator->scalar('password')->notEmptyString('password')
            ->minLength('password', 12)
            ->add('password', 'complexity', [
                'rule' => [self::class, 'isStrong'],
                'message' => self::MESSAGE,
            ]);
    }

    /** Bcrypt must receive the full password without a NUL byte or truncation. */
    public static function isHashable(string $value): bool
    {
        return strlen($value) <= self::MAX_BYTES && !str_contains($value, "\0");
    }

    /** Passwords are not trimmed or silently transformed. */
    public static function isStrong(mixed $value): bool
    {
        return is_string($value) && self::isHashable($value) && mb_strlen($value) >= 12
            && preg_match('/[A-Z]/', $value) && preg_match('/[a-z]/', $value)
            && preg_match('/[0-9]/', $value) && preg_match('/[^a-zA-Z0-9\s]/', $value);
    }
}
