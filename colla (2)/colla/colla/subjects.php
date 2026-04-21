<?php
/**
 * Server-rendered subject list + HTML forms for add/edit/delete (works without JS).
 * Uses output buffering so redirects can run after optional early logic.
 */
declare(strict_types=1);

ob_start();

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/request-url.php';
require_login_page();

$uid = (int) $currentUser['id'];
$subjectScript = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/subjects.php'));
$subjectPageAbs = absolute_url_current_script();

/* `subjects.php?` (question mark, no params) is harmless but untidy — same as no query string */
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    if (preg_match('~subjects\.php\?(?:#|$)~i', $uri)) {
        ob_end_clean();
        header('Location: ' . $subjectPageAbs, true, 302);
        exit;
    }
}

require_once __DIR__ . '/includes/ensure_subjects_table.php';
try {
    ensure_subjects_table($pdo);
} catch (Throwable $e) {
    $flashErr = 'Subjects could not be loaded right away. Please refresh the page or try again in a moment.' . planner_technical_append($e);
}

function subject_normalize_difficulty(string $d): string
{
    $d = strtolower(trim($d));
    return in_array($d, ['easy', 'medium', 'hard'], true) ? $d : 'medium';
}

$flashOk = '';
if (!isset($flashErr)) {
    $flashErr = '';
}
/** Keep form values after a failed validation POST */
$sticky = null;

if (isset($_GET['saved'])) {
    $flashOk = 'Subject saved.';
}
if (isset($_GET['deleted'])) {
    $flashOk = 'Subject removed.';
}
if (isset($_GET['samples'])) {
    $flashOk = 'Sample modules loaded.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postHandled = false;
    /* Some browsers/extensions drop the submit button’s name — still treat as save if the fields are present */
    $wantsSave = isset($_POST['save_subject'])
        || (
            isset($_POST['title'], $_POST['exam_date'])
            && !isset($_POST['delete_subject'])
            && !isset($_POST['load_samples'])
        );
    if ($wantsSave) {
        $postHandled = true;
        $code = trim((string) ($_POST['code'] ?? ''));
        $title = trim((string) ($_POST['title'] ?? ''));
        $exam = trim((string) ($_POST['exam_date'] ?? ''));
        $diff = subject_normalize_difficulty((string) ($_POST['difficulty'] ?? 'medium'));
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $editId = isset($_POST['subject_id']) ? (int) $_POST['subject_id'] : 0;

        if ($exam !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exam)) {
            $dt = date_create($exam);
            if ($dt instanceof DateTimeInterface) {
                $exam = $dt->format('Y-m-d');
            }
        }

        if ($title === '' || $exam === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exam)) {
            $flashErr = 'Title and a valid exam date (YYYY-MM-DD) are required.';
            $sticky = [
                'subject_id' => $editId,
                'code' => $code,
                'title' => $title,
                'exam_date' => $exam,
                'difficulty' => $diff,
                'notes' => $notes,
            ];
        } else {
            try {
                if ($editId > 0) {
                    $chk = $pdo->prepare('SELECT id FROM subjects WHERE id = ? AND user_id = ? LIMIT 1');
                    $chk->execute([$editId, $uid]);
                    if (!$chk->fetch()) {
                        $flashErr = 'Subject not found.';
                        $sticky = [
                            'subject_id' => $editId,
                            'code' => $code,
                            'title' => $title,
                            'exam_date' => $exam,
                            'difficulty' => $diff,
                            'notes' => $notes,
                        ];
                    } else {
                        $st = $pdo->prepare(
                            'UPDATE subjects SET code = ?, title = ?, exam_date = ?, difficulty = ?, notes = ? WHERE id = ? AND user_id = ?'
                        );
                        $st->execute([$code, $title, $exam, $diff, $notes === '' ? null : $notes, $editId, $uid]);
                        ob_end_clean();
                        header('Location: ' . $subjectPageAbs . '?saved=1');
                        exit;
                    }
                } else {
                    $st = $pdo->prepare(
                        'INSERT INTO subjects (user_id, code, title, exam_date, difficulty, notes) VALUES (?,?,?,?,?,?)'
                    );
                    $st->execute([$uid, $code, $title, $exam, $diff, $notes === '' ? null : $notes]);
                    ob_end_clean();
                    header('Location: ' . $subjectPageAbs . '?saved=1');
                    exit;
                }
            } catch (Throwable $e) {
                $flashErr = 'Could not save this subject. Please try again.' . planner_technical_append($e);
                $sticky = [
                    'subject_id' => $editId,
                    'code' => $code,
                    'title' => $title,
                    'exam_date' => $exam,
                    'difficulty' => $diff,
                    'notes' => $notes,
                ];
            }
        }
    }

    if (isset($_POST['delete_subject'])) {
        $postHandled = true;
        $did = (int) ($_POST['delete_id'] ?? 0);
        if ($did > 0) {
            $st = $pdo->prepare('DELETE FROM subjects WHERE id = ? AND user_id = ?');
            $st->execute([$did, $uid]);
            ob_end_clean();
            header('Location: ' . $subjectPageAbs . '?deleted=1');
            exit;
        }
    }

    if (isset($_POST['load_samples'])) {
        $postHandled = true;
        $replace = !empty($_POST['replace_existing']);
        $stc = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE user_id = ?');
        $stc->execute([$uid]);
        $existing = (int) $stc->fetchColumn();
        if ($existing > 0 && !$replace) {
            $flashErr = 'You already have subjects. Tick “Replace…” or delete them first.';
        } else {
            try {
                if ($replace) {
                    $pdo->prepare('DELETE FROM subjects WHERE user_id = ?')->execute([$uid]);
                }
                $samples = require __DIR__ . '/includes/sample-subjects.php';
                $ins = $pdo->prepare(
                    'INSERT INTO subjects (user_id, code, title, exam_date, difficulty, notes) VALUES (?,?,?,?,?,?)'
                );
                $pdo->beginTransaction();
                foreach ($samples as $s) {
                    $ins->execute([
                        $uid,
                        $s['code'],
                        $s['title'],
                        $s['exam_date'],
                        $s['difficulty'],
                        $s['notes'] ?? null,
                    ]);
                }
                $pdo->commit();
                ob_end_clean();
                header('Location: ' . $subjectPageAbs . '?samples=1');
                exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $flashErr = 'Could not load sample modules. Please try again.' . planner_technical_append($e);
            }
        }
    }

    if (!$postHandled && $_POST !== []) {
        $flashErr = $flashErr !== ''
            ? $flashErr
            : 'The form was not recognised (missing save action). Use the Save subject button, or clear cache and try again.';
    }
}

/** Always an array — PHP 8 crashes on $null['key'] even with ?? in some cases */
$formEmpty = [
    'id' => 0,
    'code' => '',
    'title' => '',
    'exam_date' => '',
    'difficulty' => 'medium',
    'notes' => '',
];

$editRow = $formEmpty;
if ($sticky !== null) {
    $editRow = array_merge($formEmpty, [
        'id' => (int) ($sticky['subject_id'] ?? 0),
        'code' => (string) ($sticky['code'] ?? ''),
        'title' => (string) ($sticky['title'] ?? ''),
        'exam_date' => (string) ($sticky['exam_date'] ?? ''),
        'difficulty' => (string) ($sticky['difficulty'] ?? 'medium'),
        'notes' => (string) ($sticky['notes'] ?? ''),
    ]);
} elseif (isset($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    if ($eid > 0) {
        try {
            $st = $pdo->prepare('SELECT id, code, title, exam_date, difficulty, notes FROM subjects WHERE id = ? AND user_id = ? LIMIT 1');
            $st->execute([$eid, $uid]);
            $fetched = $st->fetch();
            if ($fetched) {
                $editRow = array_merge($formEmpty, $fetched);
                $editRow['id'] = (int) $editRow['id'];
            }
        } catch (Throwable $e) {
            $flashErr = $flashErr !== '' ? $flashErr : 'That subject could not be opened. Return to the list and try again.';
        }
    }
}

$subjectsList = [];
$listQueryError = '';
try {
    $stList = $pdo->prepare(
        'SELECT id, code, title, exam_date, difficulty, notes FROM subjects WHERE user_id = ? ORDER BY exam_date ASC, id ASC'
    );
    $stList->execute([$uid]);
    $subjectsList = $stList->fetchAll();
} catch (Throwable $e) {
    $listQueryError = $e->getMessage();
    if ($flashErr === '') {
        $flashErr = 'Could not load your subject list. Please refresh the page.' . planner_technical_append($listQueryError);
    }
}

$isEditing = (int) ($editRow['id'] ?? 0) > 0;

$pageTitle = 'Subjects';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/boot-script.php';
?>

<h1 class="page-heading">Subjects</h1>
<p class="page-lead mb-3">Add your modules and exam dates. The planner uses this list to rank priorities and split your week.</p>
<?php
$workflowStep = 'subjects';
require __DIR__ . '/includes/partials/workflow-strip.php';
?>
<?php if ($subjectsList !== []) { ?>
    <div class="card mb-4">
        <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <p class="small text-secondary mb-0"><?php echo count($subjectsList); ?> subject(s) on file — continue to your weekly plan.</p>
            <a class="btn btn-sm btn-primary" href="planner.php">Open planner</a>
        </div>
    </div>
<?php } else { ?>
    <p class="small text-muted mb-4">No subjects yet. Add at least one module below, then open the planner to see suggested hours.</p>
<?php } ?>

<?php if ($flashOk !== '') { ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($flashOk); ?></div>
<?php } ?>
<?php if ($flashErr !== '') { ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($flashErr); ?></div>
<?php } ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><?php echo $isEditing ? 'Edit subject' : 'Add a subject'; ?></div>
            <div class="card-body">
                <form action="<?php echo htmlspecialchars($subjectPageAbs, ENT_QUOTES, 'UTF-8'); ?>" method="post" accept-charset="utf-8">
                    <input type="hidden" name="subject_id" value="<?php echo $isEditing ? (int) $editRow['id'] : 0; ?>">
                    <div class="mb-3">
                        <label class="form-label" for="f-code">Subject / module code</label>
                        <input type="text" class="form-control" id="f-code" name="code" placeholder="e.g. EEC10212" maxlength="40"
                               value="<?php echo htmlspecialchars((string) ($editRow['code'] ?? '')); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="f-title">Subject title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="f-title" name="title" required placeholder="Module name"
                               value="<?php echo htmlspecialchars((string) ($editRow['title'] ?? '')); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="f-exam">Exam date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="f-exam" name="exam_date" required
                               value="<?php echo htmlspecialchars((string) ($editRow['exam_date'] ?? '')); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="f-difficulty">Level of difficulty</label>
                        <select class="form-select" id="f-difficulty" name="difficulty" aria-label="Difficulty">
                            <?php
                            $curDiff = $editRow['difficulty'] ?? 'medium';
                            foreach (['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $v => $label) {
                                $sel = $curDiff === $v ? ' selected' : '';
                                echo '<option value="' . htmlspecialchars($v) . '"' . $sel . '>' . htmlspecialchars($label) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="f-notes">Notes (optional)</label>
                        <textarea class="form-control" id="f-notes" name="notes" rows="2"><?php echo htmlspecialchars((string) ($editRow['notes'] ?? '')); ?></textarea>
                    </div>
                    <button type="submit" name="save_subject" value="1" class="btn btn-primary"><?php echo $isEditing ? 'Update subject' : 'Save subject'; ?></button>
                    <?php if ($isEditing) { ?>
                        <a class="btn btn-outline-secondary ms-2" href="<?php echo htmlspecialchars($subjectPageAbs, ENT_QUOTES, 'UTF-8'); ?>">Cancel edit</a>
                    <?php } ?>
                </form>
                <hr class="my-4">
                <form action="<?php echo htmlspecialchars($subjectPageAbs, ENT_QUOTES, 'UTF-8'); ?>" method="post" class="mb-0">
                    <p class="small text-secondary mb-2">Load sample modules (optional).</p>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="replace_existing" value="1" id="replace_existing">
                        <label class="form-check-label small" for="replace_existing">Replace my existing subjects</label>
                    </div>
                    <button type="submit" name="load_samples" value="1" class="btn btn-outline-primary btn-sm">Load samples</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Your subjects</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <caption class="visually-hidden">Your saved subjects and exam dates</caption>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Title</th>
                            <th>Exam</th>
                            <th>Difficulty</th>
                            <th>Notes</th>
                            <th><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($subjectsList === []) { ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    No subjects yet — add one with the form on the left.
                                </td>
                            </tr>
                        <?php } else { ?>
                            <?php foreach ($subjectsList as $row) { ?>
                                <tr>
                                    <td><?php echo htmlspecialchars((string) $row['code']); ?></td>
                                    <td><?php echo htmlspecialchars((string) $row['title']); ?></td>
                                    <td><?php echo htmlspecialchars((string) $row['exam_date']); ?></td>
                                    <?php $badgeDiff = subject_normalize_difficulty((string) ($row['difficulty'] ?? 'medium')); ?>
                                    <td><span class="badge rounded-pill badge-diff-<?php echo htmlspecialchars($badgeDiff, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($badgeDiff, ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td class="small text-secondary"><?php echo $row['notes'] !== null && $row['notes'] !== '' ? htmlspecialchars((string) $row['notes']) : '—'; ?></td>
                                    <td class="text-nowrap">
                                        <a class="btn btn-sm btn-outline-primary" href="<?php echo htmlspecialchars($subjectPageAbs, ENT_QUOTES, 'UTF-8'); ?>?edit=<?php echo (int) $row['id']; ?>">Edit</a>
                                        <form action="<?php echo htmlspecialchars($subjectPageAbs, ENT_QUOTES, 'UTF-8'); ?>" method="post" class="d-inline" onsubmit="return confirm('Remove this subject?');">
                                            <input type="hidden" name="delete_subject" value="1">
                                            <input type="hidden" name="delete_id" value="<?php echo (int) $row['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
