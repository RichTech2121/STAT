<?php
/** pages/subjects/delete.php - DELETE a subject (POST only). Blocked while it still has tasks. */
require_once __DIR__ . '/../../includes/auth.php';
requireRole('student');
requirePostWithCsrf('/pages/subjects/');

$user      = currentUser();
$subjectId = toId($_POST['id'] ?? '');

try {
    $pdo  = getConnection();
    $stmt = $pdo->prepare(
        "SELECT s.name, COALESCE(SUM(t.status = 'Pending'), 0) AS task_count
         FROM subjects s
         LEFT JOIN tasks t ON t.subject_id = s.id AND t.user_id = s.user_id
         WHERE s.id = :id AND s.user_id = :uid
         GROUP BY s.id"
    );
    $stmt->execute([':id' => $subjectId, ':uid' => $user['id']]);
    $subject = $stmt->fetch();

    if (!$subject) {
        setFlash('error', 'That subject was already deleted or could not be found.');
    } elseif ($subject['task_count'] > 0) {
        $n = $subject['task_count'];
        setFlash('error', 'This subject still has ' . $n . ' pending task' . ($n === 1 ? '' : 's') . '. Complete or remove them first.');
    } else {
        $pdo->prepare('DELETE FROM subjects WHERE id = :id AND user_id = :uid')
            ->execute([':id' => $subjectId, ':uid' => $user['id']]);
        logActivity($user['id'], 'subject_deleted', $subject['name']);
        setFlash('success', 'Subject deleted.');
    }
} catch (PDOException $error) {
    logError('subjects/delete.php', $error);
    // 23000 = a task was added to this subject at the same moment (foreign key RESTRICT)
    setFlash('error', $error->getCode() === '23000'
        ? 'This subject still has pending tasks. Complete or remove them first.'
        : 'We could not delete that subject right now. Please try again later.');
}
redirect('/pages/subjects/');
