<?php
/**
 * Small helpers used everywhere: load config once, read debug flag, detect HTTPS,
 * and optionally append a short technical hint to user-facing errors.
 */
declare(strict_types=1);

/** Load and cache config.php (database + app flags). */
function planner_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/config.php';
    }
    return $cfg;
}

/** True when app.debug is on — APIs may return more detail on failures. */
function planner_debug(): bool
{
    $app = planner_config()['app'] ?? [];
    return (bool) ($app['debug'] ?? true);
}

/**
 * True if this request is HTTPS (direct or behind a proxy when trust_forwarded_https is set).
 * Used so session cookies get the "secure" flag only when appropriate.
 */
function planner_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    $app = planner_config()['app'] ?? [];
    if (!empty($app['trust_forwarded_https']) && !empty($_SERVER['HTTP_X_FORWARDED_PROTO'])
        && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return false;
}

/** Optional suffix for HTML error messages when debug is on (keeps messages short). */
function planner_technical_append(Throwable|string $e): string
{
    if (!planner_debug()) {
        return '';
    }
    $msg = $e instanceof Throwable ? $e->getMessage() : $e;
    $msg = substr($msg, 0, 300);
    return ' Technical: ' . $msg;
}
