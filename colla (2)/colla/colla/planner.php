<?php
/**
 * Weekly plan UI, ranked subjects, study timer, and plan override saves (JS + APIs).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_login_page();

require_once __DIR__ . '/includes/ensure_subjects_table.php';
require_once __DIR__ . '/includes/ensure_planner_extras.php';
try {
    ensure_subjects_table($pdo);
    ensure_planner_extras_tables($pdo);
} catch (Throwable $e) {
    // First load can create tables; if this fails, APIs will still try again.
}

$pageTitle = 'Planner';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/boot-script.php';
?>

<div id="planner-root">
    <h1 class="page-heading">Planner</h1>
    <p class="page-lead mb-3">
        Set hours per day, review your ranked list, then tweak this week’s blocks if you need to. <strong>Recalculate</strong> refreshes the automatic split and clears manual hour edits for this week. <strong>Save manual hours</strong> keeps your edits.
    </p>
    <?php
    $workflowStep = 'planner';
    require __DIR__ . '/includes/partials/workflow-strip.php';
    ?>

    <div class="card mb-4">
        <div class="card-body row align-items-end g-3">
            <div class="col-md-4">
                <label class="form-label" for="planner-hours">Hours per day</label>
                <input type="number" class="form-control" id="planner-hours" min="1" max="12" step="0.5" value="4" aria-describedby="planner-hours-help">
                <div id="planner-hours-help" class="form-text">Each day’s hours are split by <strong>priority</strong> — sooner exams and harder subjects get a larger share. You can change this value anytime.</div>
            </div>
            <div class="col-md-4 d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn btn-primary" id="btn-regenerate">Recalculate</button>
                <button type="button" class="btn btn-outline-secondary" id="btn-save-plan-slots">Save manual hours</button>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">Ranked subjects</div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <caption class="visually-hidden">All subjects ranked by planning score</caption>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Subject</th>
                        <th>Days until exam</th>
                        <th>Score</th>
                        <th>Relative priority</th>
                    </tr>
                </thead>
                <tbody id="planner-ranked"></tbody>
            </table>
        </div>
    </div>

    <h2 class="h5 mb-2">This week</h2>
    <p class="small text-muted mb-3">Suggested hours per subject use your daily total, shared in proportion to <strong>priority</strong> (urgency + difficulty)—not equal slices. Edit any cell and <strong>Save manual hours</strong> when you are happy.</p>
    <div class="row mb-4" id="planner-week"></div>

    <div class="card mb-4">
        <div class="card-header">Study timer</div>
        <div class="card-body">
            <p class="small text-muted mb-3">Press <strong>Start</strong> when you begin, <strong>Pause</strong> for breaks, then <strong>Log session</strong> to save the elapsed time. Choose the subject first (you can change it while paused).</p>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label" for="study-log-subject">Subject</label>
                    <select class="form-select" id="study-log-subject" aria-label="Subject">
                        <option value="">General / other</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="study-log-date">Log to date</label>
                    <input type="date" class="form-control" id="study-log-date" aria-describedby="study-log-date-help">
                    <div id="study-log-date-help" class="form-text">Usually today; change if you are catching up for another day.</div>
                </div>
            </div>
            <div class="study-timer-face text-center rounded-3 py-4 px-3 mb-3" id="study-timer-panel">
                <div class="font-monospace fs-1 fw-semibold text-body mb-1" id="study-timer-display" aria-live="polite">00:00</div>
                <div class="small text-muted" id="study-timer-sub">Ready</div>
            </div>
            <div class="d-flex flex-wrap gap-2 justify-content-center mb-2">
                <button type="button" class="btn btn-primary" id="study-timer-start">Start</button>
                <button type="button" class="btn btn-outline-secondary" id="study-timer-pause" disabled>Pause</button>
                <button type="button" class="btn btn-outline-secondary" id="study-timer-resume" disabled>Resume</button>
                <button type="button" class="btn btn-outline-danger" id="study-timer-reset">Reset</button>
                <button type="button" class="btn btn-success" id="study-timer-log" disabled>Log session</button>
            </div>
            <p class="small text-muted text-center mb-0" id="study-timer-hint"></p>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <caption class="visually-hidden">Recently logged study sessions</caption>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Subject</th>
                            <th>Hours</th>
                        </tr>
                    </thead>
                    <tbody id="study-log-body"></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
