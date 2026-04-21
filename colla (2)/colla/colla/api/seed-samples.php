<?php
/**
 * POST only: insert sample subjects for the logged-in user; optional { replace: true } wipes first.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_login_api();

header('Content-Type: application/json; charset=utf-8');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Only POST (no accidental GET from a link).
if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'POST only']);
    exit;
}

$uid = (int) $currentUser['id'];
$raw = file_get_contents('php://input');
$in = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
$replace = !empty($in['replace']);

$stc = $pdo->prepare('SELECT COUNT(*) AS c FROM subjects WHERE user_id = ?');
$stc->execute([$uid]);
$existing = (int) ($stc->fetch()['c'] ?? 0);

if ($existing > 0 && !$replace) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'error' => 'You already have subjects. On Subjects, tick “Replace my existing subjects” when loading samples, or delete them first.',
    ]);
    exit;
}

try {
    if ($replace) {
        $del = $pdo->prepare('DELETE FROM subjects WHERE user_id = ?');
        $del->execute([$uid]);
    }

    $samples = require __DIR__ . '/../includes/sample-subjects.php';
    $st = $pdo->prepare(
        'INSERT INTO subjects (user_id, code, title, exam_date, difficulty, notes) VALUES (?,?,?,?,?,?)'
    );
    $pdo->beginTransaction();
    foreach ($samples as $s) {
        $st->execute([
            $uid,
            $s['code'],
            $s['title'],
            $s['exam_date'],
            $s['difficulty'],
            $s['notes'] ?? null,
        ]);
    }
    $pdo->commit();

    $list = $pdo->prepare('SELECT id, code, title, exam_date, difficulty, notes FROM subjects WHERE user_id = ? ORDER BY exam_date ASC');
    $list->execute([$uid]);
    $rows = $list->fetchAll();
    foreach ($rows as &$r) {
        $r['id'] = (int) $r['id'];
    }
    unset($r);

    echo json_encode(['ok' => true, 'subjects' => $rows, 'message' => $replace ? 'Replaced with sample modules.' : 'Sample modules added.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not insert samples.']);
}
