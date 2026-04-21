<?php
/**
 * Planner manual edits: GET overrides in a date range; POST clear_week or save_week slots.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login_api();

header('Content-Type: application/json; charset=utf-8');
$uid = (int) $currentUser['id'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

require_once __DIR__ . '/../includes/ensure_subjects_table.php';
require_once __DIR__ . '/../includes/ensure_planner_extras.php';
// Ensure plan_slot_overrides table exists before any query.
try {
    ensure_subjects_table($pdo);
    ensure_planner_extras_tables($pdo);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Planner could not load saved hours. Please try again.']);
    exit;
}

try {
    // List rows for calendar week window (start/end inclusive, YYYY-MM-DD).
    if ($method === 'GET') {
        $start = isset($_GET['start']) ? trim((string) $_GET['start']) : '';
        $end = isset($_GET['end']) ? trim((string) $_GET['end']) : '';
        if ($start === '' || $end === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'start and end (YYYY-MM-DD) are required.']);
            exit;
        }
        $st = $pdo->prepare(
            'SELECT slot_date, subject_id, hours FROM plan_slot_overrides
             WHERE user_id = ? AND slot_date >= ? AND slot_date <= ?'
        );
        $st->execute([$uid, $start, $end]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['subject_id'] = (int) $r['subject_id'];
            $r['hours'] = (float) $r['hours'];
        }
        unset($r);
        echo json_encode(['ok' => true, 'overrides' => $rows]);
        exit;
    }

    // JSON body: { action, ... }.
    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $in = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        if (!is_array($in)) {
            $in = [];
        }
        $action = isset($in['action']) ? (string) $in['action'] : '';

        // Remove all overrides for the 7 days starting at start.
        if ($action === 'clear_week') {
            $start = isset($in['start']) ? trim((string) $in['start']) : '';
            if ($start === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'Valid start date required.']);
                exit;
            }
            $dt = new DateTimeImmutable($start);
            $end = $dt->modify('+6 days')->format('Y-m-d');
            $del = $pdo->prepare(
                'DELETE FROM plan_slot_overrides WHERE user_id = ? AND slot_date >= ? AND slot_date <= ?'
            );
            $del->execute([$uid, $start, $end]);
            echo json_encode(['ok' => true, 'cleared' => true]);
            exit;
        }

        // Replace week with new slot list; each slot must belong to this user’s subject.
        if ($action === 'save_week') {
            $start = isset($in['start']) ? trim((string) $in['start']) : '';
            $slots = isset($in['slots']) && is_array($in['slots']) ? $in['slots'] : [];
            if ($start === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) {
                http_response_code(400);
                echo json_encode(['ok' => false, 'error' => 'Valid start date required.']);
                exit;
            }
            $dt = new DateTimeImmutable($start);
            $end = $dt->modify('+6 days')->format('Y-m-d');

            $pdo->beginTransaction();
            $del = $pdo->prepare(
                'DELETE FROM plan_slot_overrides WHERE user_id = ? AND slot_date >= ? AND slot_date <= ?'
            );
            $del->execute([$uid, $start, $end]);

            $chk = $pdo->prepare('SELECT id FROM subjects WHERE id = ? AND user_id = ? LIMIT 1');
            $ins = $pdo->prepare(
                'INSERT INTO plan_slot_overrides (user_id, slot_date, subject_id, hours) VALUES (?,?,?,?)'
            );
            foreach ($slots as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $d = isset($row['slot_date']) ? trim((string) $row['slot_date']) : '';
                $sid = isset($row['subject_id']) ? (int) $row['subject_id'] : 0;
                $h = isset($row['hours']) ? (float) $row['hours'] : 0.0;
                if ($d === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || $sid <= 0) {
                    continue;
                }
                if ($d < $start || $d > $end) {
                    continue;
                }
                if ($h < 0.1 || $h > 12) {
                    continue;
                }
                $chk->execute([$sid, $uid]);
                if (!$chk->fetch()) {
                    continue;
                }
                $ins->execute([$uid, $d, $sid, round($h, 2)]);
            }
            $pdo->commit();
            echo json_encode(['ok' => true, 'saved' => true]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Unknown action.']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error.']);
}
