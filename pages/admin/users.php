
<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$me = currentUser();

$q = trim($_GET['search'] ?? '');

$roleFilter = in_array(
    $_GET['role'] ?? '',
    ['admin', 'student'],
    true
) ? $_GET['role'] : '';

$registeredDate = trim($_GET['registered_date'] ?? '');

// Validate selected date.
if ($registeredDate !== '') {
    $dateObject = DateTime::createFromFormat(
        '!Y-m-d',
        $registeredDate
    );

    if (
        !$dateObject ||
        $dateObject->format('Y-m-d') !== $registeredDate
    ) {
        $registeredDate = '';
    }
}

// APPROVE ADMIN
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'approve_admin'
) {
    verifyCsrf();

    $id = toId($_POST['user_id'] ?? '');

    if ($id === '' || $id === $me['id']) {
        setFlash('error', 'Invalid approval request.');
        redirect('pages/admin/users.php');
    }

    try {
        $approve = $pdo->prepare(
            "UPDATE users
             SET is_approved = 1
             WHERE id = ?
             AND role = 'admin'
             AND is_approved = 0"
        );

        $approve->execute([$id]);

        if ($approve->rowCount() > 0) {
            setFlash(
                'success',
                'Administrator account approved successfully.'
            );
        } else {
            setFlash(
                'error',
                'No pending administrator request was found.'
            );
        }

    } catch (Throwable $e) {
        logError($e);
        setFlash('error', 'Unable to approve administrator.');
    }

    redirect('pages/admin/users.php');
}

// DELETE USER
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'delete_user'
) {
    verifyCsrf();

    $id = toId($_POST['user_id'] ?? '');

    if ($id === '' || $id === $me['id']) {
        setFlash('error', 'You cannot delete your own account.');
        redirect('pages/admin/users.php');
    }

    try {
        $attStmt = $pdo->prepare(
            'SELECT attachment
             FROM tasks
             WHERE user_id = ?
             AND attachment IS NOT NULL'
        );

        $attStmt->execute([$id]);
        $attachments = $attStmt->fetchAll(PDO::FETCH_COLUMN);

        $delete = $pdo->prepare(
            'DELETE FROM users WHERE id = ?'
        );

        $delete->execute([$id]);

        if ($delete->rowCount() > 0) {
            foreach ($attachments as $file) {
                $path = __DIR__ . '/../../uploads/' .
                    basename((string) $file);

                if (is_file($path)) {
                    @unlink($path);
                }
            }

            setFlash('success', 'User account deleted.');
        } else {
            setFlash('error', 'User account not found.');
        }

    } catch (Throwable $e) {
        logError($e);
        setFlash('error', 'Unable to delete user account.');
    }

    redirect('pages/admin/users.php');
}

// SEARCH AND FILTER USERS
$sql = "
    SELECT
        id,
        full_name,
        email,
        role,
        is_approved,
        created_at
    FROM users
";

$where = [];
$params = [];

// Search by name or email.
if ($q !== '') {
    $where[] = '(full_name LIKE ? OR email LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}

// Filter by role.
if ($roleFilter !== '') {
    $where[] = 'role = ?';
    $params[] = $roleFilter;
}

// Filter by ANY selected registration date.
if ($registeredDate !== '') {
    $where[] = 'DATE(created_at) = ?';
    $params[] = $registeredDate;
}

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= "
    ORDER BY
    (role = 'admin' AND is_approved = 0) DESC,
    created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$users = $stmt->fetchAll();

// COUNT PENDING ADMIN REQUESTS
$pendingAdminCount = $pdo->query(
    "SELECT COUNT(*)
     FROM users
     WHERE role = 'admin'
     AND is_approved = 0"
)->fetchColumn();

$pageTitle = 'Users';

require __DIR__ . '/../../includes/header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">ACCOUNT ADMINISTRATION</span>
        <h1>Users</h1>
        <p class="muted">
            Manage registered accounts and administrator requests.
        </p>
    </div>
</div>

<?php if ($pendingAdminCount > 0): ?>
    <div class="alert error">
        <?= $pendingAdminCount ?>
        administrator account request(s) are waiting for approval.
    </div>
<?php endif; ?>

<section class="panel">

    <div class="users-toolbar">

        <div>
            <h2>Registered Accounts</h2>

            <p class="muted">
                Review accounts and approve administrator requests.
            </p>

            <a class="btn primary" href="user_form.php">
                ＋ Add account
            </a>
        </div>

        <!-- SEARCH AND FILTER FORM -->
        <form method="get" class="user-search">

            <input
                type="search"
                name="search"
                value="<?= e($q) ?>"
                placeholder="Search name or email"
            >

            <!-- ROLE FILTER -->
            <select name="role" aria-label="Filter by role">

                <option value="">All roles</option>

                <option
                    value="student"
                    <?= $roleFilter === 'student' ? 'selected' : '' ?>
                >
                    Student
                </option>

                <option
                    value="admin"
                    <?= $roleFilter === 'admin' ? 'selected' : '' ?>
                >
                    Admin
                </option>

            </select>

            <!-- ANY REGISTRATION DATE FILTER -->
            <input
                type="date"
                name="registered_date"
                value="<?= e($registeredDate) ?>"
                aria-label="Choose registration date"
                title="Choose any registration date"
            >

            <button class="btn primary" type="submit">
                Filter
            </button>

            <?php if (
                $q !== '' ||
                $roleFilter !== '' ||
                $registeredDate !== ''
            ): ?>

                <a class="btn secondary" href="users.php">
                    Reset
                </a>

            <?php endif; ?>

        </form>

    </div>

    <!-- USERS TABLE -->
    <div class="table-wrap">

        <table>

            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Approval</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!$users): ?>

                    <tr>
                        <td colspan="6" class="empty-state">
                            No accounts found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($users as $u): ?>

                        <tr>

                            <td>
                                <?= e($u['full_name']) ?>

                                <?= $u['id'] === $me['id']
                                    ? ' (you)'
                                    : '' ?>
                            </td>

                            <td>
                                <?= e($u['email']) ?>
                            </td>

                            <td>
                                <span class="pill">
                                    <?= e(ucfirst($u['role'])) ?>
                                </span>
                            </td>

                            <td>

                                <?php if (
                                    $u['role'] === 'admin' &&
                                    (int)$u['is_approved'] === 0
                                ): ?>

                                    <span class="pill">
                                        Pending Approval
                                    </span>

                                <?php elseif ($u['role'] === 'admin'): ?>

                                    <span class="pill">
                                        Approved
                                    </span>

                                <?php else: ?>

                                    <span class="muted">
                                        Not Required
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= $u['created_at']
                                    ? date(
                                        'M j, Y',
                                        strtotime($u['created_at'])
                                    )
                                    : '—' ?>
                            </td>

                            <td class="user-actions">

                                <!-- EDIT -->
                                <a
                                    class="btn small secondary"
                                    href="edit_user.php?id=<?= e($u['id']) ?>"
                                >
                                    Edit
                                </a>

                                <!-- APPROVE ADMIN -->
                                <?php if (
                                    $u['role'] === 'admin' &&
                                    (int)$u['is_approved'] === 0 &&
                                    $u['id'] !== $me['id']
                                ): ?>

                                    <form
                                        method="post"
                                        class="inline-form"
                                        data-confirm="Approve this administrator account?"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf"
                                            value="<?= e(csrfToken()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="approve_admin"
                                        >

                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= e($u['id']) ?>"
                                        >

                                        <button
                                            class="btn small primary"
                                            type="submit"
                                        >
                                            Approve
                                        </button>

                                    </form>

                                <?php endif; ?>

                                <!-- DELETE -->
                                <?php if ($u['id'] !== $me['id']): ?>

                                    <form
                                        method="post"
                                        class="inline-form"
                                        data-confirm="Delete this user account?"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf"
                                            value="<?= e(csrfToken()) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete_user"
                                        >

                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= e($u['id']) ?>"
                                        >

                                        <button
                                            class="btn small danger"
                                            type="submit"
                                        >
                                            Delete
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="muted">
                                        Your account
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
