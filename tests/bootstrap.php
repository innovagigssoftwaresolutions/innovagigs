<?php

$root = dirname(__DIR__);
$cachedConfig = $root.'/bootstrap/cache/config.php';

if (is_file($cachedConfig) && ! unlink($cachedConfig)) {
    throw new RuntimeException('Unable to clear cached Laravel configuration before testing.');
}

putenv('APP_ENV=testing');
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=:memory:');
$_ENV['APP_ENV'] = 'testing';
$_SERVER['APP_ENV'] = 'testing';
$_ENV['DB_CONNECTION'] = 'sqlite';
$_SERVER['DB_CONNECTION'] = 'sqlite';
$_ENV['DB_DATABASE'] = ':memory:';
$_SERVER['DB_DATABASE'] = ':memory:';

require $root.'/vendor/autoload.php';
