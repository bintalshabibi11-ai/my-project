<?php
/**
 * Login form. POST validates email/password, sets session, redirects to ?next= (sanitised).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

if ($currentUser !== null) {
    header('Location: index.php');
    exit;
}

$error = '';
$email = '';
$nextParam = trim((string) ($_GET['next'] ?? 'index.php'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $next = trim((string) ($_POST['next'] ?? 'index.php'));
    if ($email === '' || $password === '') {
        $error = 'Enter email and password.';
    } else {
        $ok = attempt_login($pdo, $email, $password);
        if ($ok === null) {
            $error = 'Invalid email or password.';
        } else {
            login_user($ok['id']);
            // Only allow relative redirects (block open redirect / header injection).
            if ($next === '' || strpos($next, "\n") !== false || strpos($next, '//') === 0 || preg_match('/^https?:/i', $next)) {
                $next = 'index.php';
            }
            $nextParam = $next;
            header('Location: ' . $next);
            exit;
        }
    }
    $nextParam = trim((string) ($_POST['next'] ?? 'index.php'));
}

$pageTitle = 'Log in';
$bodyExtraClass = 'page-auth';
require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
        <h1 class="page-heading mb-4">Log in</h1>
        <?php if ($error !== '') { ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>
        <form method="post" action="login.php" class="card auth-card">
            <div class="card-body">
                <input type="hidden" name="next" value="<?php echo htmlspecialchars($nextParam); ?>">
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required autocomplete="username" value="<?php echo htmlspecialchars($email); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary w-100">Log in</button>
            </div>
        </form>
        <p class="text-center mt-3 small"><a href="register.php">No account? Register</a></p>
    </div>
</div>

<?php require __DIR__ . '/includes/footer-min.php'; ?>
