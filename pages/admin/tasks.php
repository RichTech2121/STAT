<?php
/** pages/admin/tasks.php - READ: every student's tasks (view only) with search and filters. */
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$filters = readTaskFilters();
$tasks   = [];
$studentOptions = [];
$subjectOptions = [];
$dbError = '';

try {
    $pdo   = getConnection();
    $tasks = fetchTasks($pdo, $filters, null);
    $stmt  = $pdo->query("SELECT id, full_name FROM users WHERE role = 'student' ORDER BY full_name");
    foreach ($stmt->fetchAll() as $row) {
        $studentOptions[$row['id']] = $row['full_name'];
    }
} catch (PDOException $error) {
    logError('admin/tasks.php', $error);
    $dbError = 'We could not load the tasks right now. Please try again later.';
}

$hasFilters  = $filters['q'] !== '' || $filters['status'] !== '' || $filters['priority'] !== '' || $filters['user_id'] !== '' || $filters['subject_id'] !== '';
$exportUrl   = BASE_URL . '/pages/tasks/export.php?' . http_build_query(array_filter($filters));
$showStudent = true;
$canEdit     = false;

$pageTitle = 'All tasks';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>All student tasks</h1>
        <p class="muted">Check what is pending, in progress, and completed across the system.</p>
    </div>
</div>

<?php if ($dbError): ?>
    <div class="alert alert-error"><?= e($dbError) ?></div>
<?php else: ?>
    <section class="panel"><?php require __DIR__ . '/../../includes/task_filters.php'; ?></section>
    <section class="panel"><?php require __DIR__ . '/../../includes/task_table.php'; ?></section>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
