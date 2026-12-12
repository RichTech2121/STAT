<?php
/** pages/tasks/delete.php - DELETE a task (POST only, confirmed in the browser first). */
require_once __DIR__ . '/../../includes/auth.php';
requireRole('student');
requirePostWithCsrf('/pages/tasks/');

$user   = currentUser();
$taskId = toId($_POST['id'] ?? '');

try {
    $pdo  = getConnection();
    $stmt = $pdo->prepare('SELECT title, attachment FROM tasks WHERE id = :id AND user_id = :uid');
    $stmt->execute([':id' => $taskId, ':uid' => $user['id']]);
    $task = $stmt->fetch();

    if (!$task) {
        setFlash('error', 'That task was already deleted or could not be found.');
    } else {
        $pdo->prepare('DELETE FROM tasks WHERE id = :id AND user_id = :uid')
            ->execute([':id' => $taskId, ':uid' => $user['id']]);
        deleteAttachment($task['attachment']);
        logActivity($user['id'], 'task_deleted', $task['title']);
        setFlash('success', 'Task deleted.');
    }
} catch (PDOException $error) {
    logError('tasks/delete.php', $error);
    setFlash('error', 'We could not delete that task right now. Please try again later.');
}
redirect('/pages/tasks/');
