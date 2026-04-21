<?php
/**
 * Public landing (module pitch, workflow). Logged-in users redirect to index.php.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

if ($currentUser !== null) {
    header('Location: index.php', true, 302);
    exit;
}

$pageTitle = 'Home';
$bodyExtraClass = 'page-home';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/partials/home-hero.php';
require __DIR__ . '/includes/footer-min.php';
