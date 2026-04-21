<?php
/**
 * Subjects for the logged-in user: GET list, POST create/update, PUT update, DELETE.
 * Helpers below read JSON or form bodies and always return JSON then exit.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login_api();

header('Content-Type: application/json; charset=utf-8');
$uid = (int) $currentUser['id'];

require_once __DIR__ . '/../includes/ensure_subjects_table.php';
try {
    ensure_subjects_table($pdo);
} catch (Throwable $e) {
    $setupErr = planner_debug() ? ('Setup failed: ' . $e->getMessage()) : 'Subject list is temporarily unavailable. Please try again.';
    json_out(['ok' => false, 'error' => $setupErr], 500);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

/** Raw php://input decoded as array, or []. */
function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $j = json_decode($raw, true);
    return is_array($j) ? $j : [];
}

/** JSON body or normal form POST (application/x-www-form-urlencoded / multipart) */
function read_request_payload(): array
{
    if (!empty($_POST)) {
        return $_POST;
    }
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ct, 'application/json') !== false || stripos($ct, 'application/javascript') !== false) {
        return read_json_body();
    }
    $j = read_json_body();
    return $j !== [] ? $j : $_POST;
}

/** Force difficulty to one of easy|medium|hard. */
function normalize_difficulty(string $d): string
{
    $d = strtolower(trim($d));
    return in_array($d, ['easy', 'medium', 'hard'], true) ? $d : 'medium';
}

/** Send JSON, set HTTP status, stop script. */
function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    $flags = JSON_UNESCAPED_UNICODE;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    echo json_encode($data, $flags);
    exit;
}

try {
    // GET — ordered list for dashboard / planner JS.
    if ($method === 'GET') {
        $st = $pdo->prepare(
            'SELECT id, code, title, exam_date, difficulty, notes FROM subjects WHERE user_id = ? ORDER BY exam_date ASC, id ASC'
        );
        $st->execute([$uid]);
        $rows = $st->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
        }
        unset($r);
        json_out(['ok' => true, 'subjects' => $rows]);
    }

    // POST — id>0 updates; id omitted inserts (same route keeps hosting simple).
    if ($method === 'POST') {
        $in = read_request_payload();
        $id = isset($in['id']) ? (int) $in['id'] : 0;

        $code = isset($in['code']) ? trim((string) $in['code']) : '';
        $title = isset($in['title']) ? trim((string) $in['title']) : '';
        $exam = isset($in['exam_date']) ? trim((string) $in['exam_date']) : '';
        $diff = normalize_difficulty((string) ($in['difficulty'] ?? 'medium'));
        $notes = isset($in['notes']) ? trim((string) $in['notes']) : '';

        if ($title === '' || $exam === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exam)) {
            json_out(['ok' => false, 'error' => 'Title and a valid exam date (YYYY-MM-DD) are required.'], 400);
        }

        if ($id > 0) {
            $chk = $pdo->prepare('SELECT id FROM subjects WHERE id = ? AND user_id = ? LIMIT 1');
            $chk->execute([$id, $uid]);
            if (!$chk->fetch()) {
                json_out(['ok' => false, 'error' => 'Subject not found.'], 404);
            }
            $st = $pdo->prepare(
                'UPDATE subjects SET code = ?, title = ?, exam_date = ?, difficulty = ?, notes = ? WHERE id = ? AND user_id = ?'
            );
            $st->execute([$code, $title, $exam, $diff, $notes === '' ? null : $notes, $id, $uid]);
            json_out(['ok' => true, 'subject' => ['id' => $id, 'code' => $code, 'title' => $title, 'exam_date' => $exam, 'difficulty' => $diff, 'notes' => $notes]]);
        }

        $st = $pdo->prepare(
            'INSERT INTO subjects (user_id, code, title, exam_date, difficulty, notes) VALUES (?,?,?,?,?,?)'
        );
        $st->execute([$uid, $code, $title, $exam, $diff, $notes === '' ? null : $notes]);
        $newId = (int) $pdo->lastInsertId();
        json_out(['ok' => true, 'subject' => ['id' => $newId, 'code' => $code, 'title' => $title, 'exam_date' => $exam, 'difficulty' => $diff, 'notes' => $notes]]);
    }

    // PUT — explicit update by id (optional for clients that send PUT).
    if ($method === 'PUT') {
        $in = read_request_payload();
        if ($in === []) {
            $in = read_json_body();
        }
        $id = isset($in['id']) ? (int) $in['id'] : 0;
        if ($id < 1) {
            json_out(['ok' => false, 'error' => 'Missing subject id.'], 400);
        }
        $chk = $pdo->prepare('SELECT id FROM subjects WHERE id = ? AND user_id = ? LIMIT 1');
        $chk->execute([$id, $uid]);
        if (!$chk->fetch()) {
            json_out(['ok' => false, 'error' => 'Subject not found.'], 404);
        }
        $code = isset($in['code']) ? trim((string) $in['code']) : '';
        $title = isset($in['title']) ? trim((string) $in['title']) : '';
        $exam = isset($in['exam_date']) ? trim((string) $in['exam_date']) : '';
        $diff = normalize_difficulty((string) ($in['difficulty'] ?? 'medium'));
        $notes = isset($in['notes']) ? trim((string) $in['notes']) : '';
        if ($title === '' || $exam === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exam)) {
            json_out(['ok' => false, 'error' => 'Title and a valid exam date are required.'], 400);
        }
        $st = $pdo->prepare(
            'UPDATE subjects SET code = ?, title = ?, exam_date = ?, difficulty = ?, notes = ? WHERE id = ? AND user_id = ?'
        );
        $st->execute([$code, $title, $exam, $diff, $notes === '' ? null : $notes, $id, $uid]);
        json_out(['ok' => true, 'subject' => ['id' => $id, 'code' => $code, 'title' => $title, 'exam_date' => $exam, 'difficulty' => $diff, 'notes' => $notes]]);
    }

    // DELETE — ?id= or JSON body { id }.
    if ($method === 'DELETE') {
        $delId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($delId < 1) {
            $in = read_json_body();
            $delId = isset($in['id']) ? (int) $in['id'] : 0;
        }
        if ($delId < 1) {
            json_out(['ok' => false, 'error' => 'Missing id.'], 400);
        }
        $st = $pdo->prepare('DELETE FROM subjects WHERE id = ? AND user_id = ?');
        $st->execute([$delId, $uid]);
        json_out(['ok' => true, 'deleted' => $st->rowCount() > 0]);
    }

    json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
} catch (Throwable $e) {
    $msg = planner_debug()
        ? ('Server error: ' . $e->getMessage())
        : 'Something went wrong. Please try again.';
    json_out(['ok' => false, 'error' => $msg], 500);
}
