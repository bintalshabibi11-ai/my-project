<?php
/**
 * Sign-up form: validates input, register_user(), login_user(), redirect to dashboard.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

if ($currentUser !== null) {
    header('Location: index.php');
    exit;
}

$error = '';
$fullName = '';
$email = '';
$studentNumber = '';
$groupName = 'AMU_B4_G9';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $password2 = (string) ($_POST['password2'] ?? '');
    $studentNumber = trim((string) ($_POST['student_number'] ?? ''));
    $groupName = trim((string) ($_POST['group_name'] ?? ''));

    if ($fullName === '' || $email === '' || $password === '') {
        $error = 'Name, email, and password are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $password2) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $newId = register_user($pdo, $fullName, $email, $password, $studentNumber ?: null, $groupName ?: null);
            login_user($newId);
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ((int) $e->errorInfo[1] === 1062) {
                $error = 'That email is already registered. Try logging in.';
            } else {
                $error = 'Could not create your account. Please try again in a moment.';
            }
        }
    }
}

$pageTitle = 'Register';
$bodyExtraClass = 'page-auth';
require __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <h1 class="page-heading mb-4">Create account</h1>
        <?php if ($error !== '') { ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php } ?>
        <form method="post" action="register.php" class="card auth-card">
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label" for="full_name">Full name</label>
                    <input type="text" class="form-control" id="full_name" name="full_name" required maxlength="120" value="<?php echo htmlspecialchars($fullName); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required autocomplete="username" value="<?php echo htmlspecialchars($email); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="student_number">Student number (optional)</label>
                    <input type="text" class="form-control" id="student_number" name="student_number" maxlength="32" value="<?php echo htmlspecialchars($studentNumber); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="group_name">Group name (optional)</label>
                    <input type="text" class="form-control" id="group_name" name="group_name" maxlength="120" value="<?php echo htmlspecialchars($groupName); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password (min 8 characters)</label>
                    <input type="password" class="form-control" id="password" name="password" required minlength="8" autocomplete="new-password">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password2">Confirm password</label>
                    <input type="password" class="form-control" id="password2" name="password2" required minlength="8" autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-primary w-100">Register</button>
            </div>
        </form>
        <p class="text-center mt-3 small"><a href="login.php">Already have an account? Log in</a></p>
    </div>
</div>

<?php require __DIR__ . '/includes/footer-min.php'; ?>
