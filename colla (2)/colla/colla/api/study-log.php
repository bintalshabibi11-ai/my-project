<?php
/**
 * GET: recent log rows, or ?aggregate=week for sum of last 7 days.
 * POST: one log row (timer or manual) with optional subject_id.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login_api();

header('Content-Type: application/json; charset=utf-8');
$uid = (int) $currentUser['id'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

require_once __DIR__ . '/../includes/ensure_subjects_table.php';
require_once __DIR__ . '/../includes/ensure_planner_extras.php';
try {
    ensure_subjects_table($pdo);
    ensure_planner_extras_tables($pdo);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Study log is temporarily unavailable. Please try again.']);
    exit;
}

try {
    if ($method === 'GET') {
        // Dashboard one-liner: total hours logged in the rolling 7-day window.
        if (isset($_GET['aggregate']) && (string) $_GET['aggregate'] === 'week') {
            $st = $pdo->prepare(
                'SELECT COALESCE(SUM(hours), 0) FROM study_time_logs
                 WHERE user_id = ? AND log_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()'
            );
            $st->execute([$uid]);
            $sum = round((float) $st->fetchColumn(), 2);
            echo json_encode(['ok' => true, 'week_hours' => $sum]);
            exit;
        }

        // Planner “recent activity” table (newest first, capped).
        $st = $pdo->prepare(
            'SELECT l.id, l.log_date, l.subject_id, l.hours, l.notes,
                    s.code AS subject_code, s.title AS subject_title
             FROM study_time_logs l
             LEFT JOIN subjects s ON s.id = l.subject_id AND s.user_id = ?
             WHERE l.user_id = ?
             ORDER BY l.log_date DESC, l.id DESC
             LIMIT 40'
        );
        $st->execute([$uid, $uid]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['subject_id'] = $r['subject_id'] !== null ? (int) $r['subject_id'] : null;
            $r['hours'] = (float) $r['hours'];
        }
        unset($r);
        echo json_encode(['ok' => true, 'logs' => $rows]);
        exit;
    }

    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $in = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        if (!is_array($in)) {
            $in = [];
        }
        $logDate = isset($in['log_date']) ? trim((string) $in['log_date']) : '';
        $hours = isset($in['hours']) ? (float) $in['hours'] : 0.0;
        $sid = isset($in['subject_id']) ? (int) $in['subject_id'] : 0;
        $notes = isset($in['notes']) ? trim((string) $in['notes']) : '';
        if ($notes !== '' && strlen($notes) > 255) {
            $notes = substr($notes, 0, 255);
        }

        if ($logDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $logDate)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Valid log_date (YYYY-MM-DD) is required.']);
            exit;
        }
        /* Allow short timer sessions (minimum 1 minute); cap at 24 h */
        if ($hours < (1 / 60) || $hours > 24) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Duration must be between 1 minute and 24 hours.']);
            exit;
        }

        $subjectId = null;
        if ($sid > 0) {
            $chk = $pdo->prepare('SELECT id FROM subjects WHERE id = ? AND user_id = ? LIMIT 1');
            $chk->execute([$sid, $uid]);
            if (!$chk->fetch()) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'Subject not found.']);
                exit;
            }
            $subjectId = $sid;
        }

        $ins = $pdo->prepare(
            'INSERT INTO study_time_logs (user_id, log_date, subject_id, hours, notes) VALUES (?,?,?,?,?)'
        );
        $ins->execute([$uid, $logDate, $subjectId, round($hours, 2), $notes === '' ? null : $notes]);
        $newId = (int) $pdo->lastInsertId();
        echo json_encode(['ok' => true, 'id' => $newId]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error.']);
}
