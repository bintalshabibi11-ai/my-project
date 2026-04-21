<?php
/**
 * Read-only statistics page: aggregates from subjects and study_time_logs in PHP.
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
    // Stats page still loads if DDL helpers fail (shows zeros).
}

$uid = (int) $currentUser['id'];
$hPerDay = get_user_hours_per_day($pdo, $uid);

$stats = [
    'subject_count' => 0,
    'upcoming_count' => 0,
    'nearest_date' => null,
    'nearest_label' => null,
    'urgent_14' => 0,
    'week_hours' => 0.0,
    'total_logged' => 0.0,
    'difficulty' => ['easy' => 0, 'medium' => 0, 'hard' => 0],
    'week_bars' => [],
    'recent_logs' => [],
    'db_error' => false,
];

try {
    $st = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE user_id = ?');
    $st->execute([$uid]);
    $stats['subject_count'] = (int) $st->fetchColumn();

    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM subjects WHERE user_id = ? AND exam_date >= CURDATE()'
    );
    $st->execute([$uid]);
    $stats['upcoming_count'] = (int) $st->fetchColumn();

    $st = $pdo->prepare(
        'SELECT code, title, exam_date FROM subjects WHERE user_id = ? AND exam_date >= CURDATE() ORDER BY exam_date ASC, id ASC LIMIT 1'
    );
    $st->execute([$uid]);
    $next = $st->fetch(PDO::FETCH_ASSOC);
    if ($next) {
        $stats['nearest_date'] = (string) $next['exam_date'];
        $code = trim((string) ($next['code'] ?? ''));
        $stats['nearest_label'] = $code !== '' ? $code . ' — ' . (string) $next['title'] : (string) $next['title'];
    }

    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM subjects WHERE user_id = ? AND exam_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 14 DAY)'
    );
    $st->execute([$uid]);
    $stats['urgent_14'] = (int) $st->fetchColumn();

    $st = $pdo->prepare(
        'SELECT COALESCE(SUM(hours), 0) FROM study_time_logs WHERE user_id = ? AND log_date BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND CURDATE()'
    );
    $st->execute([$uid]);
    $stats['week_hours'] = round((float) $st->fetchColumn(), 2);

    $st = $pdo->prepare('SELECT COALESCE(SUM(hours), 0) FROM study_time_logs WHERE user_id = ?');
    $st->execute([$uid]);
    $stats['total_logged'] = round((float) $st->fetchColumn(), 2);

    $st = $pdo->prepare(
        'SELECT difficulty, COUNT(*) AS c FROM subjects WHERE user_id = ? GROUP BY difficulty'
    );
    $st->execute([$uid]);
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $d = strtolower((string) ($row['difficulty'] ?? ''));
        if (isset($stats['difficulty'][$d])) {
            $stats['difficulty'][$d] = (int) $row['c'];
        }
    }

    $weekBars = [];
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime('-' . $i . ' days'));
        $weekBars[$d] = 0.0;
    }
    $st = $pdo->prepare(
        'SELECT log_date, COALESCE(SUM(hours), 0) AS h FROM study_time_logs
         WHERE user_id = ? AND log_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND log_date <= CURDATE()
         GROUP BY log_date'
    );
    $st->execute([$uid]);
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $ld = (string) $row['log_date'];
        if (array_key_exists($ld, $weekBars)) {
            $weekBars[$ld] = round((float) $row['h'], 2);
        }
    }
    ksort($weekBars);
    $stats['week_bars'] = $weekBars;

    $st = $pdo->prepare(
        'SELECT l.log_date, l.hours, l.notes, s.code AS subject_code, s.title AS subject_title
         FROM study_time_logs l
         LEFT JOIN subjects s ON s.id = l.subject_id AND s.user_id = ?
         WHERE l.user_id = ?
         ORDER BY l.log_date DESC, l.id DESC
         LIMIT 10'
    );
    $st->execute([$uid, $uid]);
    $stats['recent_logs'] = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $stats['db_error'] = true;
}

$diffTotal = array_sum($stats['difficulty']);
$weekMax = max(0.01, max($stats['week_bars'] ?: [0]));

$pageTitle = 'Statistics';
$bodyExtraClass = 'page-stats-dash';

require __DIR__ . '/includes/header.php';
?>

<div id="stats-dashboard" class="stats-dash">
    <div class="stats-dash__head row align-items-end g-3 mb-4">
        <div class="col-lg-8">
            <h1 class="stats-dash__title mb-2">Statistics</h1>
            <p class="stats-dash__lead mb-0">A snapshot of your subjects, exams, and logged study time—updated every time you load the page.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
            <a href="subjects.php" class="btn btn-sm btn-outline-primary me-2">Subjects</a>
            <a href="planner.php" class="btn btn-sm btn-primary">Planner</a>
        </div>
    </div>

    <?php if ($stats['db_error']) { ?>
        <div class="alert alert-warning">Some of this page could not be loaded. Please refresh and try again.</div>
    <?php } ?>

    <div class="row g-3 g-xl-4 mb-4">
        <div class="col-6 col-xl-3">
            <div class="stats-kpi">
                <p class="stats-kpi__label">Subjects</p>
                <p class="stats-kpi__value"><?php echo (int) $stats['subject_count']; ?></p>
                <p class="stats-kpi__hint">Modules on file</p>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stats-kpi stats-kpi--teal">
                <p class="stats-kpi__label">Upcoming exams</p>
                <p class="stats-kpi__value"><?php echo (int) $stats['upcoming_count']; ?></p>
                <p class="stats-kpi__hint">From today onward</p>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stats-kpi stats-kpi--amber">
                <p class="stats-kpi__label">Due in 14 days</p>
                <p class="stats-kpi__value"><?php echo (int) $stats['urgent_14']; ?></p>
                <p class="stats-kpi__hint">Closer horizon</p>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stats-kpi stats-kpi--violet">
                <p class="stats-kpi__label">Logged (7 days)</p>
                <p class="stats-kpi__value"><?php echo htmlspecialchars((string) $stats['week_hours']); ?><span class="stats-kpi__unit">h</span></p>
                <p class="stats-kpi__hint">Study timer &amp; entries</p>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-4">
            <div class="stats-panel h-100">
                <h2 class="stats-panel__title">Next exam</h2>
                <?php if ($stats['nearest_date'] !== null) { ?>
                    <p class="stats-panel__hero mb-1"><?php echo htmlspecialchars($stats['nearest_label'] ?? ''); ?></p>
                    <p class="stats-panel__meta mb-0"><?php echo htmlspecialchars($stats['nearest_date']); ?></p>
                <?php } else { ?>
                    <p class="text-secondary mb-0">No upcoming exam dates yet. Add subjects with future exam dates.</p>
                <?php } ?>
                <hr class="my-4 opacity-25">
                <p class="stats-panel__label mb-1">Hours per day (planner)</p>
                <p class="stats-panel__big mb-0"><?php echo htmlspecialchars((string) $hPerDay); ?> <span class="text-secondary fs-6 fw-normal">h</span></p>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="stats-panel h-100">
                <h2 class="stats-panel__title">Study logged — last 7 days</h2>
                <p class="small text-secondary mb-3">Height shows hours logged per day (max in this window scales to 100%).</p>
                <div class="stats-chart" role="img" aria-label="Bar chart of study hours per day for the last week">
                    <?php foreach ($stats['week_bars'] as $date => $hours) {
                        $label = date('D j', strtotime($date . 'T12:00:00'));
                        $pct = min(100, round(($hours / $weekMax) * 100));
                        ?>
                        <div class="stats-chart__col">
                            <div class="stats-chart__bar-wrap" title="<?php echo htmlspecialchars($date . ': ' . $hours . ' h'); ?>">
                                <div class="stats-chart__bar" style="height: <?php echo (int) $pct; ?>%;"></div>
                            </div>
                            <span class="stats-chart__lab"><?php echo htmlspecialchars($label); ?></span>
                        </div>
                    <?php } ?>
                </div>
                <p class="small text-muted mt-3 mb-0">All-time logged: <strong><?php echo htmlspecialchars((string) $stats['total_logged']); ?> h</strong></p>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="stats-panel h-100">
                <h2 class="stats-panel__title">Difficulty mix</h2>
                <?php if ($diffTotal === 0) { ?>
                    <p class="text-secondary small mb-0">Add subjects to see how your workload is distributed.</p>
                <?php } else { ?>
                    <div class="stats-donut-legend mb-3">
                        <?php
                        $labels = ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'];
                        foreach (['easy', 'medium', 'hard'] as $dk) {
                            $cnt = $stats['difficulty'][$dk];
                            $pct = round(($cnt / $diffTotal) * 100);
                            ?>
                            <div class="stats-donut-legend__row">
                                <span class="stats-dot stats-dot--<?php echo htmlspecialchars($dk, ENT_QUOTES, 'UTF-8'); ?>"></span>
                                <span><?php echo htmlspecialchars($labels[$dk]); ?></span>
                                <span class="ms-auto fw-semibold"><?php echo (int) $cnt; ?> <span class="text-muted fw-normal">(<?php echo (int) $pct; ?>%)</span></span>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="stats-segbar" aria-hidden="true">
                        <?php foreach (['easy', 'medium', 'hard'] as $dk) {
                            $w = $diffTotal > 0 ? round(($stats['difficulty'][$dk] / $diffTotal) * 100) : 0;
                            if ($w > 0) {
                                echo '<span class="stats-segbar__' . htmlspecialchars($dk, ENT_QUOTES, 'UTF-8') . '" style="width:' . (int) $w . '%"></span>';
                            }
                        } ?>
                    </div>
                <?php } ?>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="stats-panel h-100">
                <h2 class="stats-panel__title">Recent study log</h2>
                <?php if ($stats['recent_logs'] === []) { ?>
                    <p class="text-secondary small mb-0">Nothing logged yet. Use the study timer on the planner page.</p>
                <?php } else { ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 stats-table">
                            <caption class="visually-hidden">Latest study log entries</caption>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Subject</th>
                                    <th class="text-end">Hours</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stats['recent_logs'] as $log) {
                                    $subj = '—';
                                    if (!empty($log['subject_title'])) {
                                        $cc = trim((string) ($log['subject_code'] ?? ''));
                                        $subj = $cc !== '' ? $cc . ' — ' . (string) $log['subject_title'] : (string) $log['subject_title'];
                                    }
                                    ?>
                                    <tr>
                                        <td class="text-nowrap"><?php echo htmlspecialchars((string) $log['log_date']); ?></td>
                                        <td class="small"><?php echo htmlspecialchars($subj); ?></td>
                                        <td class="text-end fw-medium"><?php echo htmlspecialchars((string) $log['hours']); ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
