<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Http\Session;

class CaptchaService
{
    private const KEY = 'Captcha.answer';

    /** Return the current challenge, creating it when needed. */
    public function challenge(Session $session): string
    {
        if (!$session->check(self::KEY)) {
            $left = random_int(2, 8);
            $right = random_int(1, 9);
            $session->write(self::KEY, (string)($left + $right));
            $session->write('Captcha.question', sprintf('What is %d + %d?', $left, $right));
        }

        return (string)$session->read('Captcha.question');
    }

    /** Verify and consume a submitted answer. */
    public function verify(Session $session, string $answer): bool
    {
        $expected = (string)$session->consume(self::KEY);
        $session->delete('Captcha.question');

        return $expected !== '' && hash_equals($expected, trim($answer));
    }
}
