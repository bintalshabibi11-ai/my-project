<?php
declare(strict_types=1);

/**
 * Full URL of the running script (scheme + host + SCRIPT_NAME). Used for self-referencing forms.
 */
function absolute_url_current_script(): string
{
    $path = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    return $scheme . '://' . $host . $path;
}
