<?php
/**
 * pages/admin/activity.php - task activity.
 * Top: latest task changes from the database (JOIN). Bottom: the activity log file.
 */
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$recent  = [];
$dbError = '';

try {
    $recent = getConnection()->query(
        'SELECT t.id, t.title, t.status, t.priority, t.created_at, t.updated_at, s.name AS subject_name, u.full_name AS student_name
         FROM tasks t
         LEFT JOIN subjects s ON s.id = t.subject_id
         INNER JOIN users u ON u.id = t.user_id
         ORDER BY t.updated_at DESC, t.id DESC
         LIMIT 20'
    )->fetchAll();
} catch (PDOException $error) {
    logError('admin/activity.php', $error);
    $dbError = 'We could not load the task activity right now. Please try again later.';
}

$logLines = array_reverse(tailLog('activity.log', 50));   // newest first

$pageTitle = 'Activity';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Task activity</h1>
        <p class="muted">The latest task changes and the most recent actions recorded by the system.</p>
    </div>
</div>

<?php if ($dbError): ?>
    <div class="alert alert-error"><?= e($dbError) ?></div>
<?php else: ?>
<section class="panel">
    <h2>Latest task changes</h2>
    <?php if (!$recent): ?>
        <div class="empty"><p>No tasks have been added yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Task</th><th>Student</th><th>Subject</th><th>Priority</th><th>Status</th><th>Last changed</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $row): ?>
                    <tr>
                        <td><a href="<?= BASE_URL ?>/pages/tasks/view.php?id=<?= e($row['id']) ?>"><?= e($row['title']) ?></a></td>
                        <td><?= e($row['student_name']) ?></td>
                        <td><?= e($row['subject_name']) ?></td>
                        <td><?= priorityBadge($row['priority']) ?></td>
                        <td><?= statusBadge($row['status']) ?></td>
                        <td><?= e(formatDateTime($row['updated_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="panel">
    <h2>Activity log</h2>
    <p class="muted small">Last <?= count($logLines) ?> entries from <code>logs/activity.log</code>, newest first.</p>
    <?php if (!$logLines): ?>
        <div class="empty"><p>No activity has been recorded yet.</p></div>
    <?php else: ?>
        <pre class="log"><?php foreach ($logLines as $line) { echo e($line) . "\n"; } ?></pre>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
