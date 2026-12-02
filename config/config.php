<?php

// Application settings and database connection settings.
// Copy config.local.example.php to config.local.php on your machine
// if you need different database credentials.

if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Tax ng Ina Mo');
}

if (!defined('APP_TAGLINE')) {
    define('APP_TAGLINE', 'Practice Philippine tax steps with fictional personas.');
}

if (!defined('PRACTICE_BANNER')) {
    define('PRACTICE_BANNER', 'Practice only. This is a learning simulator, not a real government filing.');
}

if (!defined('APP_TIMEZONE')) {
    define('APP_TIMEZONE', 'Asia/Manila');
}

if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', true);
}

$host = getenv('GP_SIM_DB_HOST');
$port = getenv('GP_SIM_DB_PORT');
$name = getenv('GP_SIM_DB_NAME');
$user = getenv('GP_SIM_DB_USER');
$pass = getenv('GP_SIM_DB_PASS');

if (!defined('DB_HOST')) {
    define('DB_HOST', $host === false ? 'localhost' : $host);
}

if (!defined('DB_PORT')) {
    define('DB_PORT', $port === false ? '5432' : $port);
}

if (!defined('DB_NAME')) {
    define('DB_NAME', $name === false ? 'gp_sim' : $name);
}

if (!defined('DB_USER')) {
    define('DB_USER', $user === false ? 'postgres' : $user);
}

if (!defined('DB_PASS')) {
    define('DB_PASS', $pass === false ? '' : $pass);
}
