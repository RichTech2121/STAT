
<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$q = trim($_GET['search'] ?? '');
$taskFilter = $_GET['task_filter'] ?? 'all';

$allowedFilters = [
    'all',
    'total',
    'completed',
    'pending',
    'progress'
];

if (!in_array($taskFilter, $allowedFilters, true)) {
    $taskFilter = 'all';
}

// Get students and their task counts
$sql = "SELECT
            u.id,
            u.full_name,
            u.email,
            u.created_at,
            COUNT(t.id) AS total_tasks,
            COALESCE(SUM(t.status = 'Completed'), 0) AS completed_tasks,
            COALESCE(SUM(t.status = 'Pending'), 0) AS pending_tasks,
            COALESCE(SUM(t.status = 'In Progress'), 0) AS progress_tasks
        FROM users u
        LEFT JOIN tasks t ON t.user_id = u.id
        WHERE u.role = 'student'";

$params = [];

if ($q !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ?)";
    $params = ["%$q%", "%$q%"];
}

$sql .= " GROUP BY u.id, u.full_name, u.email, u.created_at";

// Apply task status filter
if ($taskFilter === 'total') {
    $sql .= " HAVING COUNT(t.id) > 0";

} elseif ($taskFilter === 'completed') {
    $sql .= " HAVING COALESCE(SUM(t.status = 'Completed'), 0) > 0";

} elseif ($taskFilter === 'pending') {
    $sql .= " HAVING COALESCE(SUM(t.status = 'Pending'), 0) > 0";

} elseif ($taskFilter === 'progress') {
    $sql .= " HAVING COALESCE(SUM(t.status = 'In Progress'), 0) > 0";
}

$sql .= " ORDER BY u.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Dashboard statistics
$totalStudents = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'student'"
)->fetchColumn();

$totalTasks = $pdo->query(
    "SELECT COUNT(*) FROM tasks t
     JOIN users u ON u.id = t.user_id
     WHERE u.role = 'student'"
)->fetchColumn();

$totalCompleted = $pdo->query(
    "SELECT COUNT(*) FROM tasks t
     JOIN users u ON u.id = t.user_id
     WHERE u.role = 'student'
     AND t.status = 'Completed'"
)->fetchColumn();

$totalPending = $pdo->query(
    "SELECT COUNT(*) FROM tasks t
     JOIN users u ON u.id = t.user_id
     WHERE u.role = 'student'
     AND t.status = 'Pending'"
)->fetchColumn();

$pageTitle = 'Manage Students';

require __DIR__ . '/../../includes/header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">ADMINISTRATION</span>
        <h1>Manage Students</h1>
        <p class="muted">
            Monitor registered students and review their assignment progress.
        </p>
    </div>
</div>

<!-- Dashboard Statistics -->
<section class="stats-grid">

    <article class="stat-card">
        <small>Registered Students</small>
        <strong><?= $totalStudents ?></strong>
    </article>

    <article class="stat-card">
        <small>Total Tasks</small>
        <strong><?= $totalTasks ?></strong>
    </article>

    <article class="stat-card">
        <small>Completed Tasks</small>
        <strong><?= $totalCompleted ?></strong>
    </article>

    <article class="stat-card">
        <small>Pending Tasks</small>
        <strong><?= $totalPending ?></strong>
    </article>

</section>

<!-- Manage Students Table -->
<section class="panel">

    <div class="users-toolbar">

        <div>
            <h2>Student Records</h2>
            <p class="muted">
                Search students and view their tasks.
            </p>
        </div>

        <!-- Search and Filter -->
        <form method="get" class="user-search">

            <input
                type="search"
                name="search"
                placeholder="Search name or email"
                value="<?= e($q) ?>"
            >

            <select
                name="task_filter"
                aria-label="Filter students by task status"
                onchange="this.form.submit()"
            >
                <option value="all"
                    <?= $taskFilter === 'all' ? 'selected' : '' ?>>
                    All Students
                </option>

                <option value="total"
                    <?= $taskFilter === 'total' ? 'selected' : '' ?>>
                    Total Tasks
                </option>

                <option value="completed"
                    <?= $taskFilter === 'completed' ? 'selected' : '' ?>>
                    Completed
                </option>

                <option value="pending"
                    <?= $taskFilter === 'pending' ? 'selected' : '' ?>>
                    Pending
                </option>

                <option value="progress"
                    <?= $taskFilter === 'progress' ? 'selected' : '' ?>>
                    In Progress
                </option>

            </select>


            <?php if ($q !== '' || $taskFilter !== 'all'): ?>
                <a href="index.php" class="btn secondary">
                    Clear
                </a>
            <?php endif; ?>

        </form>

    </div>

    <!-- Students Table -->
    <div class="table-wrap">

        <table>

            <thead>
                <tr>
                    <th>Student</th>
                    <th>Email</th>
                    <th>Total Tasks</th>
                    <th>Completed</th>
                    <th>Pending</th>
                    <th>In Progress</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!$students): ?>

                    <tr>
                        <td colspan="7" class="empty-state">
                            No students found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($students as $s): ?>

                        <tr>

                            <td>
                                <strong>
                                    <?= e($s['full_name']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= e($s['email']) ?>
                            </td>

                            <td>
                                <?= $s['total_tasks'] ?>
                            </td>

                            <td>
                                <?= $s['completed_tasks'] ?>
                            </td>

                            <td>
                                <?= $s['pending_tasks'] ?>
                            </td>

                            <td>
                                <?= $s['progress_tasks'] ?>
                            </td>

                            <td>
                                <a
                                    class="btn small primary"
                                    href="student_tasks.php?id=<?= e($s['id']) ?>"
                                >
                                    View Tasks
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
