<?php
declare(strict_types=1);

namespace App\View\Helper;

use Cake\View\Helper;
use DateTimeInterface;
use DateTimeZone;

class AustralianDateHelper extends Helper
{
    /** Display Melbourne local time, including daylight saving, without changing stored dates. */
    public function format(?DateTimeInterface $date, string $fallback = 'Unavailable'): string
    {
        if ($date === null) {
            return $fallback;
        }

        return (clone $date)->setTimezone(new DateTimeZone('Australia/Melbourne'))->format('d/m/Y H:i');
    }
}
