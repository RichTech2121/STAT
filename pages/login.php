
<?php
require_once __DIR__ . '/../includes/auth.php';

if (currentUser()) {
    redirect(
        currentUser()['role'] === 'admin'
            ? 'pages/admin/index.php'
            : 'pages/dashboard.php'
    );
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    try {
        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, password,
                    role, is_approved
             FROM users
             WHERE email = ?
             LIMIT 1'
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {

            // Block unapproved administrators.
            if (
                $user['role'] === 'admin' &&
                $user['is_approved'] !== 1
            ) {
                $error = 'Your administrator account is awaiting approval from an existing administrator.';

            } else {

                session_regenerate_id(true);

                unset($user['password'], $user['is_approved']);

                $_SESSION['user'] = $user;

                $cookieOpts = [
                    'httponly' => true,
                    'samesite' => 'Lax',
                    'secure' => !empty($_SERVER['HTTPS']),
                ];

                if (!empty($_POST['remember'])) {
                    setcookie(
                        'stat_email',
                        $email,
                        $cookieOpts + [
                            'expires' => time() + 60 * 60 * 24 * 30
                        ]
                    );
                } else {
                    setcookie(
                        'stat_email',
                        '',
                        $cookieOpts + [
                            'expires' => time() - 3600
                        ]
                    );
                }

                redirect(
                    $user['role'] === 'admin'
                        ? 'pages/admin/index.php'
                        : 'pages/dashboard.php'
                );
            }

        } else {
            $error = 'Incorrect email or password.';
        }

    } catch (Throwable $e) {
        logError($e);
        $error = 'Unable to log in right now. Please try again.';
    }
}

$pageTitle = 'Log in';
require __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrap">
    <section class="form-card">

        <span class="eyebrow">WELCOME BACK</span>
        <h1>Log in to STAT</h1>

        <p class="muted">
            Your tasks are waiting for you.
        </p>

        <?php if ($error): ?>
            <div class="alert error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <input type="hidden" name="csrf"
                   value="<?= e(csrfToken()) ?>">

            <label>
                Email address
                <input
                    type="email"
                    name="email"
                    required
                    value="<?= e($_COOKIE['stat_email'] ?? '') ?>"
                >
            </label>

            <label>
                Password
                <input
                    type="password"
                    name="password"
                    required
                >
            </label>

            <label class="check-label">
                <input
                    type="checkbox"
                    name="remember"
                    value="1"
                    <?= !empty($_COOKIE['stat_email']) ? 'checked' : '' ?>
                >
                Remember email on this device
            </label>

            <button class="btn primary full" type="submit">
                Log in
            </button>

        </form>

        <p class="form-bottom">
            New to STAT?
            <a href="<?= e(BASE_URL) ?>/pages/register.php">
                Create an account
            </a>
        </p>

    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
