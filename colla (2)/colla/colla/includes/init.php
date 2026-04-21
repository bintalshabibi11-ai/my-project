<?php
/**
 * Entry include for every PHP page: config → session → DB → auth → globals.
 *
 * After this file: $data (static copy text), $pdo (database), $currentUser (array or null).
 */
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$__plannerCfg = planner_config();
$__app = $__plannerCfg['app'] ?? [];

// Production: hide PHP warnings from the browser when debug is off.
if (!($__app['debug'] ?? true)) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);
}

// Start session once; cookie path/domain come from config for subfolder installs.
if (session_status() !== PHP_SESSION_ACTIVE) {
    $cookiePath = (string) ($__app['cookie_path'] ?? '/');
    $cookieDomain = (string) ($__app['cookie_domain'] ?? '');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookiePath !== '' ? $cookiePath : '/',
        'domain' => $cookieDomain,
        'secure' => planner_https_request(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

unset($__plannerCfg, $__app);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

$data = require __DIR__ . '/data.php';
$pdo = db();
$currentUser = get_logged_in_user($pdo);
