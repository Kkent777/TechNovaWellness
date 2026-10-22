<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;
use Cake\Http\Client;
use Throwable;

/** Verifies Google reCAPTCHA v2 checkbox tokens on the server. */
class RecaptchaService
{
    private const VERIFY_URL = 'https://www.google.com/recaptcha/api/siteverify';

    /** Return the public reCAPTCHA site key for form rendering. */
    public function siteKey(): string
    {
        return (string)Configure::read('Recaptcha.siteKey');
    }

    /** Verify a browser token with Google or the explicit test bypass. */
    public function verify(string $token): bool
    {
        // Configuration alone must never disable verification in the application.
        if (
            PHP_SAPI === 'cli'
            && defined('PHPUNIT_COMPOSER_INSTALL')
            && Configure::read('Recaptcha.testBypass') === true
        ) {
            return $token === 'test-token';
        }
        $secretKey = (string)Configure::read('Recaptcha.secretKey');
        if ($token === '' || $secretKey === '') {
            return false;
        }
        try {
            $response = (new Client(['timeout' => 5]))->post(self::VERIFY_URL, array_filter([
                'secret' => $secretKey,
                'response' => $token,
            ]));
            $result = $response->getJson();

            return $response->isOk() && is_array($result) && ($result['success'] ?? false) === true;
        } catch (Throwable) {
            return false;
        }
    }
}
