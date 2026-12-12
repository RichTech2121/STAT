<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();
$user = currentUser();
$id = toId($_GET['id'] ?? '');
if ($id === '') { http_response_code(404); exit('Task not found.'); }

$sql = 'SELECT t.*, s.name AS subject_name, u.full_name AS student_name, u.id AS student_id
        FROM tasks t
        LEFT JOIN subjects s ON s.id = t.subject_id
        INNER JOIN users u ON u.id = t.user_id
        WHERE t.id = ?';
$params = [$id];
$isStudentOwner = ($user['role'] === 'student');
if ($isStudentOwner) { $sql .= ' AND t.user_id = ?'; $params[] = $user['id']; }
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$task = $stmt->fetch();
if (!$task) { http_response_code(404); exit('Task not found.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!$isStudentOwner) { http_response_code(403); exit('You cannot modify this task.'); }
    if (isset($_POST['delete'])) {
        $d = $pdo->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
        $d->execute([$id, $user['id']]);
        if ($d->rowCount()) deleteAttachment($task['attachment']);
        logActivity($user['id'], 'task_deleted', $task['title']);
        setFlash('success', 'Task deleted.');
        redirect('pages/tasks/index.php');
    }
}
$status = taskStatus($task['due_date'], $task['status']);
$pageTitle = 'Task details';
require __DIR__ . '/../../includes/header.php';
$backUrl = $user['role'] === 'admin'
    ? BASE_URL . '/pages/admin/student_tasks.php?id=' . rawurlencode($task['student_id'])
    : BASE_URL . '/pages/tasks/index.php';
?>
<div class="narrow">
  <div class="page-heading">
    <div>
      <span class="eyebrow">TASK DETAILS</span>
      <h1><?= e($task['title']) ?></h1>
      <p class="muted"><?= e($task['subject_name'] ?? 'No subject assigned') ?><?php if ($user['role'] === 'admin'): ?> · <?= e($task['student_name']) ?><?php endif; ?></p>
    </div>
    <a href="<?= e($backUrl) ?>" class="clear-link">← Back</a>
  </div>
  <section class="panel detail-panel">
    <div class="detail-top">
      <span class="pill <?= e(strtolower(str_replace(' ', '-', $status))) ?>"><?= e($status) ?></span>
      <span class="pill priority"><?= e($task['priority']) ?> priority</span>
    </div>
    <h3>Description</h3>
    <p class="description"><?= nl2br(e($task['description'] ?: 'No description provided.')) ?></p>
    <div class="detail-grid">
      <div><small>DUE DATE</small><b><?= e(formatDate($task['due_date'])) ?></b></div>
      <div><small>CREATED</small><b><?= e(formatDate($task['created_at'])) ?></b></div>
    </div>
    <?php if ($task['attachment']): ?><p><a href="download.php?id=<?= e($id) ?>">Download attached file ↓</a></p><?php endif; ?>
    <?php if ($isStudentOwner): ?>
      <div class="detail-actions">
        <a class="btn primary" href="form.php?id=<?= e($id) ?>">Edit task</a>
        <form method="post" onsubmit="return confirm('Delete this task permanently?');">
          <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
          <button class="btn danger" name="delete" value="1">Delete task</button>
        </form>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
