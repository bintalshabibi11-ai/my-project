<?php
/**
 * Opens <html>, prints <head> assets, opens <body>, prints the top navbar.
 * Expects $pageTitle (and usually $data, $currentUser from init.php).
 */
declare(strict_types=1);

if (!isset($pageTitle)) {
    $pageTitle = 'Study Planner';
}
// Which .php file is running — used to mark the active nav link.
$current = basename($_SERVER['PHP_SELF'], '.php');
if (!isset($data) || !is_array($data)) {
    $data = require __DIR__ . '/data.php';
}
if (!function_exists('planner_debug')) {
    require_once __DIR__ . '/bootstrap.php';
}
$navProject = isset($data['project']) && is_array($data['project']) ? $data['project'] : [];
$navTitle = $navProject['title'] ?? 'Smart Study Planner';
$navBrand = isset($navProject['nav_brand']) && $navProject['nav_brand'] !== ''
    ? (string) $navProject['nav_brand']
    : 'Study Planner';
$loggedIn = isset($currentUser) && is_array($currentUser);
$bodyExtraClass = isset($bodyExtraClass) ? (string) $bodyExtraClass : '';
$pageHeadExtra = isset($pageHeadExtra) ? (string) $pageHeadExtra : '';
// Cache-bust style.css in the browser when the file changes on disk.
$assetCssMtime = @filemtime(__DIR__ . '/../assets/css/style.css') ?: 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?php echo htmlspecialchars(($navProject['module_code'] ?? '') . ' — ' . $navTitle); ?>">
    <title><?php echo htmlspecialchars($pageTitle); ?> — <?php echo htmlspecialchars($navProject['module_code'] ?? 'EEC10212'); ?></title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500..700;1,9..144,500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo (int) $assetCssMtime; ?>">
    <?php echo $pageHeadExtra; ?>
</head>
<body class="d-flex flex-column min-vh-100 site-shell<?php echo $bodyExtraClass !== '' ? ' ' . htmlspecialchars($bodyExtraClass) : ''; ?>">
    <nav class="navbar navbar-expand-lg navbar-light app-navbar sticky-top" aria-label="Primary navigation">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 flex-wrap" href="<?php echo $loggedIn ? 'index.php' : 'home.php'; ?>">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="30" height="30" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect width="32" height="32" rx="8" fill="#fafaf9" stroke="#e7e5e4"/><path d="M9 11h5v10H9V11zm9 0h5v10h-5V11z" fill="#0f766e"/><path d="M11 8h10v2H11V8z" fill="#0f766e" fill-opacity=".35"/></svg>
                </span>
                <span class="d-flex flex-column flex-sm-row align-items-sm-baseline gap-sm-2">
                    <span class="brand-title"><?php echo htmlspecialchars($navBrand); ?></span>
                    <span class="navbar-subtitle d-none d-md-inline small"><?php echo htmlspecialchars($navProject['module_code'] ?? ''); ?></span>
                </span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-controls="navMain" aria-expanded="false" aria-label="Toggle menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMain">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                    <?php if ($loggedIn) { ?>
                        <li class="nav-item">
                            <a class="nav-link<?php echo $current === 'index' ? ' active' : ''; ?>" href="index.php"<?php echo $current === 'index' ? ' aria-current="page"' : ''; ?>>Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?php echo $current === 'statistics' ? ' active' : ''; ?>" href="statistics.php"<?php echo $current === 'statistics' ? ' aria-current="page"' : ''; ?>>Statistics</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?php echo $current === 'subjects' ? ' active' : ''; ?>" href="subjects.php"<?php echo $current === 'subjects' ? ' aria-current="page"' : ''; ?>>Subjects</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?php echo $current === 'planner' ? ' active' : ''; ?>" href="planner.php"<?php echo $current === 'planner' ? ' aria-current="page"' : ''; ?>>Planner</a>
                        </li>
                        <li class="nav-item ms-lg-2 d-flex align-items-center">
                            <?php
                            $navDisplay = trim((string) ($currentUser['full_name'] ?? ''));
                            if ($navDisplay === '') {
                                $navDisplay = trim((string) ($currentUser['email'] ?? ''));
                            }
                            if ($navDisplay === '') {
                                $navDisplay = 'Account';
                            }
                            ?>
                            <span class="user-pill small" title="<?php echo htmlspecialchars($navDisplay); ?>"><?php echo htmlspecialchars($navDisplay); ?></span>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link nav-link-logout" href="logout.php">Log out</a>
                        </li>
                    <?php } else { ?>
                        <li class="nav-item">
                            <a class="nav-link<?php echo $current === 'home' ? ' active' : ''; ?>" href="home.php"<?php echo $current === 'home' ? ' aria-current="page"' : ''; ?>>Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?php echo $current === 'login' ? ' active' : ''; ?>" href="login.php"<?php echo $current === 'login' ? ' aria-current="page"' : ''; ?>>Log in</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?php echo $current === 'register' ? ' active' : ''; ?>" href="register.php"<?php echo $current === 'register' ? ' aria-current="page"' : ''; ?>>Register</a>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        </div>
    </nav>
    <main class="flex-grow-1 site-main py-4 py-md-5">
        <div class="container px-3 px-sm-4">
