<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

try {
    $totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
    $totalTasks = $pdo->query('SELECT COUNT(*) FROM tasks t INNER JOIN users u ON u.id=t.user_id WHERE u.role=\'student\'')->fetchColumn();
    $pending = $pdo->query("SELECT COUNT(*) FROM tasks t INNER JOIN users u ON u.id=t.user_id WHERE u.role='student' AND t.status='Pending'")->fetchColumn();
    $inProgress = $pdo->query("SELECT COUNT(*) FROM tasks t INNER JOIN users u ON u.id=t.user_id WHERE u.role='student' AND t.status='In Progress'")->fetchColumn();
    $completed = $pdo->query("SELECT COUNT(*) FROM tasks t INNER JOIN users u ON u.id=t.user_id WHERE u.role='student' AND t.status='Completed'")->fetchColumn();
    $subjects = $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
    $recent = $pdo->query(
        'SELECT t.id, t.title, t.status, t.updated_at, u.id AS student_id, u.full_name, s.name AS subject_name
         FROM tasks t INNER JOIN users u ON u.id=t.user_id
         LEFT JOIN subjects s ON s.id=t.subject_id
         WHERE u.role=\'student\' ORDER BY t.updated_at DESC, t.id DESC LIMIT 6'
    )->fetchAll();
} catch (Throwable $error) {
    logError($error);
    setFlash('error', 'Unable to load dashboard information. Please check the database connection.');
    redirect('pages/admin/index.php');
}
$total = max(1, $totalTasks);
$pctCompleted = (int) round($completed / $total * 100);
$pctProgress = (int) round($inProgress / $total * 100);
$pctPending = (int) round($pending / $total * 100);
$pageTitle = 'Dashboard';
require __DIR__ . '/../../includes/header.php';
?>
<section class="dashboard-welcome">
    <div><p class="eyebrow">STAT / OVERVIEW</p><h1>Dashboard</h1><p class="welcome-subtitle">Welcome back, <?= e(currentUser()['full_name'] ?? 'Admin') ?>!</p></div>
</section>
<section class="dashboard-stats" aria-label="Dashboard statistics">
    <a class="dashboard-stat" href="index.php"><span class="dashboard-stat-icon">♙</span><span class="dashboard-stat-info"><span class="dashboard-stat-label">Total Students</span><strong><?= $totalStudents ?></strong></span><span class="dashboard-stat-note">Registered</span></a>
    <a class="dashboard-stat" href="index.php"><span class="dashboard-stat-icon">▤</span><span class="dashboard-stat-info"><span class="dashboard-stat-label">Total Tasks</span><strong><?= $totalTasks ?></strong></span><span class="dashboard-stat-note">All submissions</span></a>
    <a class="dashboard-stat" href="index.php"><span class="dashboard-stat-icon">✓</span><span class="dashboard-stat-info"><span class="dashboard-stat-label">Completed Tasks</span><strong><?= $completed ?></strong></span><span class="dashboard-stat-note">Finished</span></a>
    <a class="dashboard-stat" href="index.php"><span class="dashboard-stat-icon">◷</span><span class="dashboard-stat-info"><span class="dashboard-stat-label">Pending Tasks</span><strong><?= $pending ?></strong></span><span class="dashboard-stat-note">Awaiting work</span></a>
</section>
<section class="dashboard-columns">
    <div class="dashboard-panel task-overview-panel">
        <div class="dashboard-panel-heading"><div><h2>Task Overview</h2><p>Progress across all student tasks.</p></div><span class="panel-heading-icon">▥</span></div>
        <?php if ($totalTasks === 0): ?>
            <div class="dashboard-empty"><span>▤</span><strong>No tasks submitted yet</strong><p>Student task statistics will appear here.</p></div>
        <?php else: ?>
            <div class="overview-total"><strong><?= $totalTasks ?></strong><span>Total student tasks</span></div>
            <div class="overview-progress" role="img" aria-label="<?= $pctCompleted ?> percent completed, <?= $pctProgress ?> percent in progress, <?= $pctPending ?> percent pending"><span class="overview-segment completed-segment" style="width:<?= $pctCompleted ?>%"></span><span class="overview-segment progress-segment" style="width:<?= $pctProgress ?>%"></span><span class="overview-segment pending-segment" style="width:<?= $pctPending ?>%"></span></div>
            <div class="overview-legend">
                <div><span class="legend-dot dot-completed"></span><span>Completed</span><strong><?= $completed ?></strong><small><?= $pctCompleted ?>%</small></div>
                <div><span class="legend-dot dot-progress"></span><span>In progress</span><strong><?= $inProgress ?></strong><small><?= $pctProgress ?>%</small></div>
                <div><span class="legend-dot dot-pending"></span><span>Pending</span><strong><?= $pending ?></strong><small><?= $pctPending ?>%</small></div>
            </div>
        <?php endif; ?>
        <a class="dashboard-text-link" href="index.php">Manage students <span>→</span></a>
        <a class="dashboard-text-link" href="../subjects/index.php">View subjects (<?= $subjects ?>) <span>→</span></a>
    </div>
    <div class="dashboard-panel activity-panel">
        <div class="dashboard-panel-heading"><div><h2>Recent Activities</h2><p>Latest updates from students.</p></div><span class="panel-heading-icon">◷</span></div>
        <?php if (!$recent): ?>
            <div class="dashboard-empty compact"><span>◷</span><strong>No recent activity</strong><p>Student task updates will appear here.</p></div>
        <?php else: ?>
            <div class="activity-list">
                <?php foreach ($recent as $activity): ?>
                    <a class="activity-item" href="student_tasks.php?id=<?= $activity['student_id'] ?>">
                        <span class="activity-icon"><?= $activity['status'] === 'Completed' ? '✓' : ($activity['status'] === 'In Progress' ? '↻' : '▤') ?></span>
                        <span class="activity-copy"><strong><?= e($activity['title']) ?></strong><small><?= e($activity['full_name']) ?> · <?= e($activity['subject_name'] ?? 'No subject') ?></small><small><?= e(formatDateTime($activity['updated_at'])) ?></small></span>
                        <span class="activity-arrow">›</span>
                    </a>
                <?php endforeach; ?>
            </div>
            <a class="dashboard-text-link" href="index.php">View all students <span>→</span></a>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
