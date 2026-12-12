<?php
/** pages/admin/user_delete.php - DELETE an account (POST only). Removes their uploaded files too. */
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');
requirePostWithCsrf('/pages/admin/users.php');

$me     = currentUser();
$userId = toId($_POST['id'] ?? '');

if ($userId === $me['id']) {                      // an admin cannot delete themselves
    setFlash('error', 'You cannot delete your own account.');
    redirect('/pages/admin/users.php');
}

try {
    $pdo  = getConnection();
    $stmt = $pdo->prepare('SELECT full_name, email, role FROM users WHERE id = :id');
    $stmt->execute([':id' => $userId]);
    $target = $stmt->fetch();

    if (!$target) {
        setFlash('error', 'That account was already deleted or could not be found.');
        redirect('/pages/admin/users.php');
    }

    // Never delete the last admin account.
    if ($target['role'] === 'admin') {
        $admins = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        if ($admins <= 1) {
            setFlash('error', 'You cannot delete the last admin account.');
            redirect('/pages/admin/users.php');
        }
    }

    // Collect file names first; the foreign keys delete the rows (CASCADE).
    $files = $pdo->prepare('SELECT attachment FROM tasks WHERE user_id = :id AND attachment IS NOT NULL');
    $files->execute([':id' => $userId]);
    $attachments = $files->fetchAll(PDO::FETCH_COLUMN);

    $pdo->prepare('DELETE FROM users WHERE id = :id')->execute([':id' => $userId]);

    foreach ($attachments as $file) {
        deleteAttachment($file);
    }
    logActivity($me['id'], 'account_deleted', $target['email']);
    setFlash('success', 'Account for ' . $target['full_name'] . ' deleted.');
} catch (PDOException $error) {
    logError('admin/user_delete.php', $error);
    setFlash('error', 'We could not delete that account right now. Please try again later.');
}
redirect('/pages/admin/users.php');
