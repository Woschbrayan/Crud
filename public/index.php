<?php

declare(strict_types=1);

use Catalog\Application;
use Catalog\Database;
use Catalog\ProductRepository;

$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// PHP's development server asks this script for every address, files included.
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}

require dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set('America/Sao_Paulo');
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']),
    'use_strict_mode' => true,
]);

$application = new Application(new ProductRepository(Database::fromEnvironment()), $_SESSION);
$application->handle($_SERVER['REQUEST_METHOD'], $path, $_GET, $_POST)->send();
