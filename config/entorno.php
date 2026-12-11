<?php

declare(strict_types=1);

$envDetectado = getenv('APP_ENV') ?: 'desarrollo'; // 'desarrollo' | 'produccion'
define('APP_ENV', $envDetectado);
define('APP_BASE_PATH', getenv('APP_BASE_PATH') ?: '/portal-incidencias/public');
define('TIEMPO_INACTIVIDAD_MAX', 1800); // 30 minutos

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'portal_incidencias');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

if (APP_ENV === 'produccion') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
} else {
    ini_set('display_errors', '1');
    ini_set('log_errors', '1');
}
error_reporting(E_ALL);

$overrideLocal = __DIR__ . '/entorno.local.php';
if (is_file($overrideLocal)) {
    require_once $overrideLocal;
}