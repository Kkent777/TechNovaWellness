<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Cache\Cache;

/** Small cache-backed fixed-window limiter for public authentication endpoints. */
class AuthenticationRateLimiter
{
    /** Return false after too many attempts for the same endpoint, IP and account hint. */
    public function consume(string $scope, string $clientIp, string $accountHint, int $limit, int $window): bool
    {
        $key = 'auth_rate_' . hash('sha256', $scope . "\0" . $clientIp . "\0" . mb_strtolower(trim($accountHint)));
        $now = time();
        $attempts = Cache::read($key, 'default');
        if (!is_array($attempts)) {
            $attempts = [];
        }
        $attempts = array_values(array_filter($attempts, fn(int $at): bool => $at > $now - $window));
        if (count($attempts) >= $limit) {
            return false;
        }
        $attempts[] = $now;
        Cache::write($key, $attempts, 'default');

        return true;
    }
}
