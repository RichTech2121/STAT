<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
if (currentUser()['role'] === 'admin') {
    redirect('pages/admin/index.php');
}
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'quick_status') {
    verifyCsrf();
    $taskId = toId($_POST['task_id'] ?? '');
    $newStatus = $_POST['status'] ?? '';
    if ($taskId && in_array($newStatus, ['Pending', 'In Progress', 'Completed'], true)) {
        try {
            $u = $pdo->prepare('UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?');
            $u->execute([$newStatus, $taskId, $user['id']]);
            setFlash('success', 'Task status updated.');
        } catch (Throwable $e) {
            logError($e);
            setFlash('error', 'Could not update task status.');
        }
    }
    redirect('pages/dashboard.php');
}

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) total,
        COALESCE(SUM(status='Completed'),0) completed,
        COALESCE(SUM(status='In Progress'),0) progress,
        COALESCE(SUM(status='Pending'),0) pending,
        COALESCE(SUM(status<>'Completed' AND due_date<CURDATE()),0) overdue
        FROM tasks WHERE user_id=?");
    $stmt->execute([$user['id']]);
    $stats = $stmt->fetch() ?: [];

    $stmt = $pdo->prepare("SELECT t.*, s.name subject_name, s.code subject_code
        FROM tasks t LEFT JOIN subjects s ON s.id=t.subject_id
        WHERE t.user_id=? ORDER BY t.updated_at DESC, t.id DESC LIMIT 6");
    $stmt->execute([$user['id']]);
    $recentTasks = $stmt->fetchAll();

    $subjStmt = $pdo->prepare("SELECT s.id, s.name, s.code, COUNT(t.id) total_tasks,
        COALESCE(SUM(t.status<>'Completed'),0) open_tasks
        FROM subjects s LEFT JOIN tasks t ON t.subject_id=s.id AND t.user_id=s.user_id
        WHERE s.user_id=? GROUP BY s.id ORDER BY open_tasks DESC, s.name ASC LIMIT 6");
    $subjStmt->execute([$user['id']]);
    $subjects = $subjStmt->fetchAll();
} catch (Throwable $e) {
    logError($e);
    $stats = ['total' => 0, 'completed' => 0, 'progress' => 0, 'pending' => 0, 'overdue' => 0];
    $recentTasks = [];
    $subjects = [];
}

$total = (int) ($stats['total'] ?? 0);
$completed = (int) ($stats['completed'] ?? 0);
$progress = (int) ($stats['progress'] ?? 0);
$pending = (int) ($stats['pending'] ?? 0);
$overdue = (int) ($stats['overdue'] ?? 0);
$denominator = max(1, $total);
$pctCompleted = (int) round($completed / $denominator * 100);
$pctProgress = (int) round($progress / $denominator * 100);
$pctPending = (int) round($pending / $denominator * 100);

$pageTitle = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<section class="dashboard-welcome">
    <div>
        <p class="eyebrow">STAT / MY OVERVIEW</p>
        <h1>Dashboard</h1>
        <p class="welcome-subtitle">Welcome back, <?= e($user['full_name'] ?? 'Student') ?>!</p>
    </div>
    <a class="btn primary dashboard-add" href="tasks/form.php"><span aria-hidden="true">＋</span> Add a task</a>
</section>

<section class="dashboard-stats" aria-label="Your task statistics">
    <a class="dashboard-stat" href="tasks/index.php"><span class="dashboard-stat-icon">▤</span><span class="dashboard-stat-info"><span class="dashboard-stat-label">Total Tasks</span><strong><?= $total ?></strong></span><span class="dashboard-stat-note">All assignments</span></a>
    <a class="dashboard-stat" href="tasks/index.php?status=Completed"><span class="dashboard-stat-icon">✓</span><span class="dashboard-stat-info"><span class="dashboard-stat-label">Completed Tasks</span><strong><?= $completed ?></strong></span><span class="dashboard-stat-note">Finished</span></a>
    <a class="dashboard-stat" href="tasks/index.php?status=In+Progress"><span class="dashboard-stat-icon">↻</span><span class="dashboard-stat-info"><span class="dashboard-stat-label">In Progress</span><strong><?= $progress ?></strong></span><span class="dashboard-stat-note">Ongoing</span></a>
    <a class="dashboard-stat" href="tasks/index.php?status=Pending"><span class="dashboard-stat-icon">◷</span><span class="dashboard-stat-info"><span class="dashboard-stat-label">Pending Tasks</span><strong><?= $pending ?></strong></span><span class="dashboard-stat-note"><?= $overdue ?> overdue</span></a>
</section>

<section class="dashboard-columns">
    <div class="dashboard-panel task-overview-panel">
        <div class="dashboard-panel-heading"><div><h2>Task Overview</h2><p>Your assignment progress at a glance.</p></div><span class="panel-heading-icon">▥</span></div>
        <?php if ($total === 0): ?>
            <div class="dashboard-empty"><span>▤</span><strong>No tasks added yet</strong><p>Add your first assignment to start tracking your progress.</p></div>
        <?php else: ?>
            <div class="overview-total"><strong><?= $total ?></strong><span>Total tasks tracked</span></div>
            <div class="overview-progress" role="img" aria-label="<?= $pctCompleted ?> percent completed, <?= $pctProgress ?> percent in progress, <?= $pctPending ?> percent pending"><span class="overview-segment completed-segment" style="width:<?= $pctCompleted ?>%"></span><span class="overview-segment progress-segment" style="width:<?= $pctProgress ?>%"></span><span class="overview-segment pending-segment" style="width:<?= $pctPending ?>%"></span></div>
            <div class="overview-legend">
                <div><span class="legend-dot dot-completed"></span><span>Completed</span><strong><?= $completed ?></strong><small><?= $pctCompleted ?>%</small></div>
                <div><span class="legend-dot dot-progress"></span><span>In progress</span><strong><?= $progress ?></strong><small><?= $pctProgress ?>%</small></div>
                <div><span class="legend-dot dot-pending"></span><span>Pending</span><strong><?= $pending ?></strong><small><?= $pctPending ?>%</small></div>
            </div>
        <?php endif; ?>
        <a class="dashboard-text-link" href="tasks/index.php">View all tasks <span>→</span></a>
        <a class="dashboard-text-link" href="subjects/index.php">View my subjects (<?= count($subjects) ?>) <span>→</span></a>
    </div>

    <div class="dashboard-panel activity-panel">
        <div class="dashboard-panel-heading"><div><h2>Recent Activities</h2><p>Your latest assignment updates.</p></div><span class="panel-heading-icon">◷</span></div>
        <?php if (!$recentTasks): ?>
            <div class="dashboard-empty compact"><span>◷</span><strong>No recent activity</strong><p>Your tasks and updates will appear here.</p></div>
        <?php else: ?>
            <div class="activity-list">
                <?php foreach ($recentTasks as $task): ?>
                    <a class="activity-item" href="tasks/view.php?id=<?= e($task['id']) ?>">
                        <span class="activity-icon"><?= $task['status'] === 'Completed' ? '✓' : ($task['status'] === 'In Progress' ? '↻' : '▤') ?></span>
                        <span class="activity-copy"><strong><?= e($task['title']) ?></strong><small><?= e($task['subject_name'] ?? 'No subject') ?> · <?= e($task['status']) ?></small><small>Due <?= e(formatDate($task['due_date'])) ?> · Updated <?= e(formatDateTime($task['updated_at'])) ?></small></span>
                        <span class="activity-arrow">›</span>
                    </a>
                <?php endforeach; ?>
            </div>
            <a class="dashboard-text-link" href="tasks/index.php">Manage my tasks <span>→</span></a>
        <?php endif; ?>
    </div>
</section>

<?php if ($subjects): ?>
<section class="dashboard-panel student-subjects-panel">
    <div class="dashboard-panel-heading"><div><h2>My Subjects</h2><p>Quick view of your subjects and unfinished tasks.</p></div><a class="dashboard-text-link" href="subjects/index.php">View all <span>→</span></a></div>
    <div class="subject-chips">
        <?php foreach ($subjects as $subject): ?>
            <a class="subject-chip" href="tasks/index.php?subject_id=<?= e($subject['id']) ?>"><span class="chip-code"><?= e($subject['code'] ?: $subject['name']) ?></span><span class="chip-count"><?= $subject['open_tasks'] ?> open</span></a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
