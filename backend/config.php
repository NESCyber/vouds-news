<?php
declare(strict_types=1);

if (!defined('APP_NAME')) {
    define('APP_NAME', getenv('APP_NAME') ?: 'VOUDS News');
}

if (!defined('APP_BASE_URL')) {
    $envBase = getenv('APP_BASE_URL');
    if (is_string($envBase) && $envBase !== '') {
        $base = '/' . trim($envBase, '/');
    } else {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $base = preg_replace('#/(backend/admin|backend/public)(/.*)?$#', '', $scriptDir) ?? $scriptDir;
        $base = $base === '' ? '/' : $base;
    }

    define('APP_BASE_URL', rtrim($base, '/') === '' ? '/' : rtrim($base, '/'));
}

if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
}

if (!defined('DB_PORT')) {
    define('DB_PORT', getenv('DB_PORT') ?: '3306');
}

if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('DB_NAME') ?: 'vouds_news');
}

if (!defined('DB_USER')) {
    define('DB_USER', getenv('DB_USER') ?: 'root');
}

if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('DB_PASS') ?: '');
}

if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}

if (!defined('SESSION_NAME')) {
    define('SESSION_NAME', getenv('SESSION_NAME') ?: 'VOUDSSESSID');
}
