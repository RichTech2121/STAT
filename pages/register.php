
<?php
require_once __DIR__ . '/../includes/auth.php';

if (currentUser()) {
    redirect('pages/dashboard.php');
}

$errors = [];
$name = '';
$email = '';
$requestedRole = 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $requestedRole = $_POST['role'] ?? 'student';

    if (textLength($name) < 2 || textLength($name) > 100) {
        $errors[] = 'Name must be 2–100 characters.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if (!in_array($requestedRole, ['student', 'admin'], true)) {
        $errors[] = 'Choose a valid account type.';
    }

    if (!$errors) {
        try {
            // Students are automatically approved.
            // Administrators require approval.
            $isApproved = $requestedRole === 'student' ? 1 : 0;

            $stmt = $pdo->prepare(
                'INSERT INTO users
                (id, full_name, email, password, role, is_approved)
                VALUES (?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                generateId('usr'),
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $requestedRole,
                $isApproved
            ]);

            if ($requestedRole === 'admin') {
                setFlash(
                    'success',
                    'Administrator request submitted. Please wait for approval before logging in.'
                );
            } else {
                setFlash(
                    'success',
                    'Account created successfully. You can now log in.'
                );
            }

            redirect('pages/login.php');

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'That email address is already registered.';
            } else {
                logError($e);
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Create account';
require __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrap">
    <section class="form-card">

        <span class="eyebrow">GET STARTED</span>
        <h1>Create your account</h1>

        <p class="muted">
            Start organizing your academic tasks with STAT.
        </p>

        <?php foreach ($errors as $error): ?>
            <div class="alert error">
                <?= e($error) ?>
            </div>
        <?php endforeach; ?>

        <form method="post">

            <input type="hidden" name="csrf"
                   value="<?= e(csrfToken()) ?>">

            <label>
                Full name
                <input
                    name="full_name"
                    maxlength="100"
                    required
                    value="<?= e($name) ?>"
                    placeholder="Your full name"
                >
            </label>

            <label>
                Email address
                <input
                    type="email"
                    name="email"
                    maxlength="190"
                    required
                    value="<?= e($email) ?>"
                    placeholder="you@example.com"
                >
            </label>

            <label>
                Account type

                <select name="role" required>

                    <option value="student"
                        <?= $requestedRole === 'student' ? 'selected' : '' ?>>
                        Student
                    </option>

                    <option value="admin"
                        <?= $requestedRole === 'admin' ? 'selected' : '' ?>>
                        Administrator (Requires Approval)
                    </option>

                </select>

                <small class="hint">
                    Administrator accounts require approval
                    from an existing administrator.
                </small>
            </label>

            <label>
                Password
                <input
                    type="password"
                    name="password"
                    minlength="8"
                    required
                    placeholder="At least 8 characters"
                >
            </label>

            <button class="btn primary full" type="submit">
                Create account
            </button>

        </form>

        <p class="form-bottom">
            Already registered?
            <a href="<?= e(BASE_URL) ?>/pages/login.php">Log in</a>
        </p>

    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
