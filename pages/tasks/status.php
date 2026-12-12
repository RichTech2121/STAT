<?php
/** pages/tasks/status.php - quick status change from the task list (POST only). */
require_once __DIR__ . '/../../includes/auth.php';
requireRole('student');
requirePostWithCsrf('/pages/tasks/');

$user   = currentUser();
$taskId = toId($_POST['id'] ?? '');
$status = postParam('status');
$back   = safeLocalPath(postParam('back'), '/pages/tasks/');

if (!in_array($status, STATUSES, true)) {
    setFlash('error', 'Choose Pending, In Progress, or Completed.');
    header('Location: ' . $back);
    exit;
}

try {
    $stmt = getConnection()->prepare('UPDATE tasks SET status = :status WHERE id = :id AND user_id = :uid');
    $stmt->execute([':status' => $status, ':id' => $taskId, ':uid' => $user['id']]);

    // rowCount is 0 when nothing changed OR the task does not exist; check existence to tell them apart.
    if ($stmt->rowCount() === 0) {
        $exists = getConnection()->prepare('SELECT COUNT(*) FROM tasks WHERE id = :id AND user_id = :uid');
        $exists->execute([':id' => $taskId, ':uid' => $user['id']]);
        $found = $exists->fetchColumn() > 0;
        setFlash($found ? 'info' : 'error',
                 $found ? 'Status was already set to that.' : 'That task could not be found.');
    } else {
        logActivity($user['id'], 'task_status', 'task#' . $taskId . ' -> ' . $status);
        setFlash('success', 'Status changed to ' . $status . '.');
    }
} catch (PDOException $error) {
    logError('tasks/status.php', $error);
    setFlash('error', 'We could not update the status right now. Please try again later.');
}
header('Location: ' . $back);
exit;
