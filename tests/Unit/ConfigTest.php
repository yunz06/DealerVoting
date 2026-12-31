<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/config/Config.php';

use DealerVoting\Config\Config;

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dealer-voting-config-' . bin2hex(random_bytes(6));
mkdir($root);
file_put_contents($root . DIRECTORY_SEPARATOR . '.env', implode(PHP_EOL, [
    'APP_ENV=production',
    'APP_DEBUG=false',
    'APP_URL=https://example.invalid/dealer',
    'APP_TIMEZONE=UTC',
    'DB_HOST=127.0.0.1',
    'DB_PORT=3307',
    'DB_NAME=dealer_voting',
    'DB_USER=dealer_user',
    'DB_PASSWORD=secret-value-is-not-printed',
    'DB_CHARSET=utf8mb4',
]));

Config::load($root);

foreach (['APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'APP_URL' => 'https://example.invalid/dealer', 'APP_TIMEZONE' => 'UTC', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3307', 'DB_NAME' => 'dealer_voting', 'DB_USER' => 'dealer_user', 'DB_CHARSET' => 'utf8mb4'] as $key => $expected) {
    if (Config::get($key) !== $expected) {
        throw new RuntimeException('Config assertion failed for ' . $key);
    }
}
if (Config::isDebug()) throw new RuntimeException('Production debug must be disabled.');

unlink($root . DIRECTORY_SEPARATOR . '.env');
rmdir($root);
echo "PASS: .env values remain available without relying on putenv()\n";
