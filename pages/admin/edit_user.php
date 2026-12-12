
<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$currentAdmin = currentUser();

$userId = toId($_GET['id'] ?? $_POST['user_id'] ?? '');

if ($userId === '') {
    setFlash('error', 'Invalid user account.');
    redirect('pages/admin/users.php');
}

// GET USER INFORMATION
$stmt = $pdo->prepare("
    SELECT id, full_name, email, role, is_approved
    FROM users
    WHERE id = ?
");

$stmt->execute([$userId]);
$targetUser = $stmt->fetch();

if (!$targetUser) {
    setFlash('error', 'User account not found.');
    redirect('pages/admin/users.php');
}

$errors = [];

$fullName = $targetUser['full_name'];
$email = $targetUser['email'];
$role = $targetUser['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf();

    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $role = $_POST['role'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';

    // VALIDATION
    if (textLength($fullName) < 2 || textLength($fullName) > 100) {
        $errors[] = 'Full name must be between 2 and 100 characters.';
    }

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 190
    ) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (!in_array($role, ['admin', 'student'], true)) {
        $errors[] = 'Please select a valid account role.';
    }

    if ($newPassword !== '' && strlen($newPassword) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if (
        $userId === $currentAdmin['id'] &&
        $role !== 'admin'
    ) {
        $errors[] = 'You cannot remove your own administrator role.';
    }

    // CHECK DUPLICATE EMAIL
    if (!$errors) {

        $checkEmail = $pdo->prepare("
            SELECT id
            FROM users
            WHERE email = ?
            AND id <> ?
        ");

        $checkEmail->execute([$email, $userId]);

        if ($checkEmail->fetch()) {
            $errors[] = 'This email address is already registered.';
        }
    }

    // SAVE CHANGES
    if (!$errors) {

        try {

            // A student promoted to admin must wait for approval.
            // Existing admin approval status is preserved.
            if ($role === 'admin') {
                $isApproved = $targetUser['role'] === 'admin'
                    ? (int)$targetUser['is_approved']
                    : 0;
            } else {
                $isApproved = 1;
            }

            if ($newPassword !== '') {

                $hashedPassword = password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );

                $update = $pdo->prepare("
                    UPDATE users
                    SET full_name = ?,
                        email = ?,
                        role = ?,
                        is_approved = ?,
                        password = ?
                    WHERE id = ?
                ");

                $update->execute([
                    $fullName,
                    $email,
                    $role,
                    $isApproved,
                    $hashedPassword,
                    $userId
                ]);

            } else {

                $update = $pdo->prepare("
                    UPDATE users
                    SET full_name = ?,
                        email = ?,
                        role = ?,
                        is_approved = ?
                    WHERE id = ?
                ");

                $update->execute([
                    $fullName,
                    $email,
                    $role,
                    $isApproved,
                    $userId
                ]);
            }

            if ($userId === $currentAdmin['id']) {
                $_SESSION['user']['full_name'] = $fullName;
                $_SESSION['user']['email'] = $email;
                $_SESSION['user']['role'] = $role;
            }

            setFlash(
                'success',
                $role === 'admin' && $isApproved === 0
                    ? 'User updated. Administrator approval is still required.'
                    : 'User account updated successfully.'
            );

            redirect('pages/admin/users.php');

        } catch (PDOException $e) {

            logError($e);
            $errors[] = 'Unable to update the user account.';
        }
    }
}

$pageTitle = 'Edit User';

require __DIR__ . '/../../includes/header.php';
?>

<div class="page-heading">

    <div>
        <span class="eyebrow">USER MANAGEMENT</span>
        <h1>Edit User Account</h1>

        <p class="muted">
            Update the registered user's information.
        </p>
    </div>

    <a href="users.php" class="btn secondary">
        Back to Users
    </a>

</div>

<section class="panel edit-user-panel">

    <?php foreach ($errors as $error): ?>

        <div class="alert error">
            <?= e($error) ?>
        </div>

    <?php endforeach; ?>

    <form method="POST" class="edit-user-form">

        <input
            type="hidden"
            name="csrf"
            value="<?= e(csrfToken()) ?>"
        >

        <input
            type="hidden"
            name="user_id"
            value="<?= $userId ?>"
        >

        <label>
            Full Name

            <input
                type="text"
                name="full_name"
                maxlength="100"
                value="<?= e($fullName) ?>"
                required
            >
        </label>

        <label>
            Email Address

            <input
                type="email"
                name="email"
                maxlength="190"
                value="<?= e($email) ?>"
                required
            >
        </label>

        <label>
            Account Role

            <select name="role" required>

                <option
                    value="student"
                    <?= $role === 'student' ? 'selected' : '' ?>
                >
                    Student
                </option>

                <option
                    value="admin"
                    <?= $role === 'admin' ? 'selected' : '' ?>
                >
                    Administrator
                </option>

            </select>

            <?php if (
                $role === 'admin' &&
                $targetUser['is_approved'] === 0
            ): ?>

                <small class="hint">
                    This administrator account is waiting for approval.
                </small>

            <?php endif; ?>

        </label>

        <label>
            New Password

            <span class="muted">
                (Optional. Leave blank to keep the current password.)
            </span>

            <input
                type="password"
                name="new_password"
                minlength="8"
                autocomplete="new-password"
                placeholder="Enter new password"
            >
        </label>

        <div class="form-actions">

            <button type="submit" class="btn primary">
                Save Changes
            </button>

            <a href="users.php" class="btn secondary">
                Cancel
            </a>

        </div>

    </form>

</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
