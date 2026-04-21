<?php
/**
 * Users table + PHP session: login, logout, register, and "must be logged in" guards.
 */
declare(strict_types=1);

/** Load the current user row from session user_id, or null if not logged in. */
function get_logged_in_user(PDO $pdo): ?array
{
    if (empty($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
        return null;
    }
    $id = (int) $_SESSION['user_id'];
    $st = $pdo->prepare(
        'SELECT id, full_name, email, student_number, group_name, created_at FROM users WHERE id = ? LIMIT 1'
    );
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
}

/** Daily study budget from user_settings (default 4 if no row). */
function get_user_hours_per_day(PDO $pdo, int $userId): float
{
    $st = $pdo->prepare('SELECT hours_per_day FROM user_settings WHERE user_id = ? LIMIT 1');
    $st->execute([$userId]);
    $row = $st->fetch();
    if ($row && isset($row['hours_per_day'])) {
        return (float) $row['hours_per_day'];
    }
    return 4.0;
}

/** Upsert hours_per_day for one user. */
function set_user_hours_per_day(PDO $pdo, int $userId, float $hours): void
{
    $st = $pdo->prepare(
        'INSERT INTO user_settings (user_id, hours_per_day) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE hours_per_day = VALUES(hours_per_day)'
    );
    $st->execute([$userId, round($hours, 2)]);
}

/** HTML pages: redirect to login if guest. */
function require_login_page(): void
{
    global $currentUser;
    if ($currentUser === null) {
        $next = $_SERVER['REQUEST_URI'] ?? 'index.php';
        header('Location: login.php?next=' . rawurlencode($next));
        exit;
    }
}

/** JSON APIs: 401 JSON if guest. */
function require_login_api(): void
{
    global $currentUser;
    if ($currentUser === null) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'You need to log in.']);
        exit;
    }
}

/** Call after password check: new session id + store user id. */
function login_user(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

/** Clear session data and cookie. */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Insert users row + default settings; returns new user id. */
function register_user(PDO $pdo, string $fullName, string $email, string $password, ?string $studentNumber, ?string $groupName): int
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, student_number, group_name) VALUES (?,?,?,?,?)'
        );
        $st->execute([$fullName, $email, $hash, $studentNumber ?: null, $groupName ?: null]);
        $id = (int) $pdo->lastInsertId();
        $st2 = $pdo->prepare('INSERT INTO user_settings (user_id, hours_per_day) VALUES (?, 4.00)');
        $st2->execute([$id]);
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Returns ['id' => …] on success, null if email/password wrong. */
function attempt_login(PDO $pdo, string $email, string $password): ?array
{
    $st = $pdo->prepare('SELECT id, password_hash FROM users WHERE email = ? LIMIT 1');
    $st->execute([$email]);
    $row = $st->fetch();
    if (!$row || !password_verify($password, $row['password_hash'])) {
        return null;
    }
    return ['id' => (int) $row['id']];
}
