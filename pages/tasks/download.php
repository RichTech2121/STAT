<?php
/**
 * pages/tasks/download.php?id=  - sends a task's attachment.
 * Files live in /uploads (blocked from direct access), so they are served only after an owner/admin check.
 */
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$user   = currentUser();
$taskId = toId($_GET['id'] ?? '');
$back   = '/pages/tasks/view.php?id=' . $taskId;

try {
    $sql    = 'SELECT attachment FROM tasks WHERE id = :id';
    $params = [':id' => $taskId];
    if ($user['role'] !== 'admin') {
        $sql .= ' AND user_id = :uid';
        $params[':uid'] = $user['id'];
    }
    $stmt = getConnection()->prepare($sql);
    $stmt->execute($params);
    $stored = $stmt->fetchColumn();
} catch (PDOException $error) {
    logError('tasks/download.php', $error);
    setFlash('error', 'We could not open that file right now. Please try again later.');
    redirect($back);
}

$path = $stored ? UPLOAD_DIR . basename($stored) : '';

if (!$stored || !is_file($path)) {            // edge case: no file, or file missing on disk
    setFlash('error', 'That attachment could not be found.');
    redirect($back);
}

$label = attachmentLabel($stored);
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $label) . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
