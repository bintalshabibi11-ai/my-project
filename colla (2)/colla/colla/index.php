<?php
/**
 * Logged-in home: dashboard (next exam, hours, reminders, priority table) + modal for hours.
 * Guests are sent to home.php.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

if ($currentUser === null) {
    header('Location: home.php', true, 302);
    exit;
}

require_login_page();

$pageTitle = 'Dashboard';
// Short names for static copy in this template only.
$g = $data['group'];
$p = $data['project'];
$c = $data['copy'] ?? [];

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/boot-script.php';
?>

<div id="dashboard-root" class="row g-4">
    <div class="col-lg-8">
        <h1 class="page-heading">Welcome back<?php echo $currentUser['full_name'] !== '' ? ', ' . htmlspecialchars(explode(' ', trim($currentUser['full_name']))[0]) : ''; ?></h1>
        <p class="page-lead mb-3"><?php echo htmlspecialchars($c['welcome_line'] ?? ''); ?></p>
        <p class="small text-muted mb-3"><?php echo htmlspecialchars($currentUser['full_name']); ?>
            <?php if (!empty($currentUser['group_name'])) { ?>
                · <?php echo htmlspecialchars($currentUser['group_name']); ?>
            <?php } elseif (!empty($g['name'])) { ?>
                · <?php echo htmlspecialchars($g['name']); ?>
            <?php } ?>
        </p>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a href="subjects.php" class="btn btn-sm btn-primary">Add or edit subjects</a>
            <a href="planner.php" class="btn btn-sm btn-outline-primary">Open planner</a>
            <a href="statistics.php" class="btn btn-sm btn-outline-secondary">Statistics</a>
        </div>
        <?php $workflowStep = 'home'; require __DIR__ . '/includes/partials/workflow-strip.php'; ?>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h2 class="h6 card-stat-label text-muted text-uppercase mb-2">Next exam</h2>
                        <p class="mb-0 fs-5 fw-medium" id="dash-next-exam">—</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <h2 class="h6 card-stat-label text-muted text-uppercase mb-2">Study hours / day</h2>
                        <p class="mb-2"><span class="fs-5 fw-medium" id="dash-hours">—</span> <span class="text-muted small">hours</span></p>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="dash-set-hours">Change</button>
                    </div>
                </div>
            </div>
        </div>
        <p class="small text-muted mt-2 mb-0" id="dash-week-logged" style="display: none;"></p>
        <div class="card mt-4">
            <div class="card-header">Reminders</div>
            <ul class="list-group list-group-flush" id="dash-alerts" aria-live="polite" aria-relevant="additions text"></ul>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Priority</div>
            <div class="card-body small text-secondary">
                <p class="mb-2">Subjects are ranked using:</p>
                <ul class="mb-0 ps-3">
                    <li class="mb-1">How soon the exam is</li>
                    <li class="mb-1">Difficulty (easy / medium / hard)</li>
                    <li>Time left to prepare</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Subjects by priority</span>
        <a href="planner.php" class="btn btn-sm btn-primary">Open planner</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <caption class="visually-hidden">Your subjects ranked by study priority for the next exams</caption>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Subject</th>
                    <th>Days until exam</th>
                    <th>Difficulty</th>
                    <th>Priority (relative)</th>
                </tr>
            </thead>
            <tbody id="dash-top-subjects"></tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modal-hours-per-day" tabindex="-1" aria-labelledby="modal-hours-per-day-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 mb-0" id="modal-hours-per-day-title">Study hours per day</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="modal-hours-input">Hours (1–12)</label>
                <input type="number" class="form-control" id="modal-hours-input" min="1" max="12" step="0.5" autocomplete="off" aria-describedby="modal-hours-desc">
                <p class="form-text mb-0" id="modal-hours-desc">Used to split your week across subjects. You can change this anytime.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="modal-hours-save">Save</button>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
