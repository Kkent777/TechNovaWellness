<?php
declare(strict_types=1);

use Cake\Cache\Engine\ArrayEngine;
use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\Log\Engine\ArrayLog;
use Cake\Mailer\Transport\DebugTransport;

if (PHP_SAPI !== 'cli' || !defined('PHPUNIT_COMPOSER_INSTALL') || !defined('APP_TESTING') || APP_TESTING !== true) {
    throw new RuntimeException('Test configuration is only available to PHPUnit.');
}
$connection = [
    'className' => Connection::class,
    'driver' => Mysql::class,
    'unix_socket' => '/private/tmp/technova-commerce-mysql/mysql.sock',
    'host' => 'localhost',
    'username' => 'root',
    'password' => '',
    'database' => 'technova_commerce_test',
    'encoding' => 'utf8mb4',
    'timezone' => 'UTC',
    'cacheMetadata' => false,
    'url' => null,
];

return [
    'debug' => false,
    'App' => ['fullBaseUrl' => 'http://localhost'],
    'Security' => ['salt' => 'dummy-test-only-salt-never-use-in-deployment-2026'],
    'Datasources' => ['default' => $connection, 'test' => $connection],
    'EmailTransport' => [
        'default' => ['className' => DebugTransport::class, 'url' => null],
        'passwordReset' => ['className' => DebugTransport::class, 'url' => null],
        'orderStatus' => ['className' => DebugTransport::class, 'url' => null],
    ],
    'Email' => ['orderStatus' => ['transport' => 'orderStatus', 'from' => 'test@example.test']],
    'Cache' => array_fill_keys(
        ['default', '_cake_model_', '_cake_translations_'],
        ['className' => ArrayEngine::class, 'url' => null],
    ),
    'Log' => array_fill_keys(['debug', 'error', 'queries', 'audit'], ['className' => ArrayLog::class, 'url' => null]),
    'Stripe' => ['secretKey' => '', 'webhookSecret' => ''],
    'Recaptcha' => ['siteKey' => 'dummy-site-key', 'secretKey' => '', 'testBypass' => true],
];
