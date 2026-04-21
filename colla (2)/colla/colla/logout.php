<?php
/**
 * Destroys PHP session and sends user to home.php (public).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
logout_user();
header('Location: home.php');
exit;
