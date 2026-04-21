<?php
/**
 * Outputs one <script> that sets window.STUDY_PLANNER_BOOT for assets/js/app.js.
 * apiPrefix fixes requests when the site lives in a subfolder (e.g. /colla/).
 */
declare(strict_types=1);

if (!isset($data) || !is_array($data)) {
    $data = require __DIR__ . '/data.php';
}

$script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$dir = str_replace('\\', '/', dirname($script));
$apiPrefix = ($dir === '/' || $dir === '' || $dir === '.') ? '' : $dir;

// Guest default; overwritten below when logged in.
$boot = [
    'loggedIn' => false,
    'project' => $data['project'] ?? [],
    'group' => $data['group'] ?? [],
    'settings' => ['hours_per_day' => 4.0],
    'apiPrefix' => $apiPrefix,
];

// Logged-in: expose user + hours so the first paint matches the database before AJAX runs.
if (!empty($currentUser) && isset($pdo) && $pdo instanceof PDO) {
    $uid = (int) $currentUser['id'];
    $hours = get_user_hours_per_day($pdo, $uid);
    $boot = [
        'loggedIn' => true,
        'user' => [
            'id' => $uid,
            'full_name' => $currentUser['full_name'],
            'email' => $currentUser['email'],
            'student_number' => $currentUser['student_number'],
            'group_name' => $currentUser['group_name'],
        ],
        'settings' => ['hours_per_day' => $hours],
        'project' => $data['project'] ?? [],
        'group' => [
            'name' => $currentUser['group_name'] ?: ($data['group']['name'] ?? ''),
        ],
        'apiPrefix' => $apiPrefix,
    ];
}
?>
<script>
window.STUDY_PLANNER_BOOT = <?php echo json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
</script>
