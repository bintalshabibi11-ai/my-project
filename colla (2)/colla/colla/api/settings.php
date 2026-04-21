<?php
/**
 * GET: { ok, hours_per_day }. POST/PUT JSON { hours_per_day }: validate 1–12 and save.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login_api();

header('Content-Type: application/json; charset=utf-8');
$uid = (int) $currentUser['id'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    // Read current value from user_settings.
    if ($method === 'GET') {
        $h = get_user_hours_per_day($pdo, $uid);
        echo json_encode(['ok' => true, 'hours_per_day' => $h]);
        exit;
    }

    // Save from JSON body or form field hours_per_day.
    if ($method === 'POST' || $method === 'PUT') {
        $raw = file_get_contents('php://input');
        $in = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        if (!is_array($in)) {
            $in = [];
        }
        $h = isset($in['hours_per_day']) ? (float) $in['hours_per_day'] : (isset($_POST['hours_per_day']) ? (float) $_POST['hours_per_day'] : 0);
        if ($h < 1 || $h > 12) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Hours per day must be between 1 and 12.']);
            exit;
        }
        set_user_hours_per_day($pdo, $uid, $h);
        echo json_encode(['ok' => true, 'hours_per_day' => round($h, 2)]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error.']);
}
