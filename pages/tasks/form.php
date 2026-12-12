<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('student');
$user = currentUser();
$id = toId($_GET['id'] ?? '');
$task = ['title' => '', 'description' => '', 'subject_id' => '', 'due_date' => '', 'priority' => 'Medium', 'status' => 'Pending', 'attachment' => ''];
$errors = [];

if (!$id && isset($_GET['subject_id'])) {
    $preSub = toId($_GET['subject_id'] ?? '');
    if ($preSub) $task['subject_id'] = (string) $preSub;
}
if ($id !== '') {
    $stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $user['id']]);
    $found = $stmt->fetch();
    if (!$found) {
        http_response_code(404);
        exit('Task not found.');
    }
    $task = $found;
}

$subjects = $pdo->prepare('SELECT id, name FROM subjects WHERE user_id = ? ORDER BY name');
$subjects->execute([$user['id']]);
$subjectRows = $subjects->fetchAll();

$allowedMimeByExt = [
    'pdf'  => ['application/pdf'],
    'png'  => ['image/png'],
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'doc'  => ['application/msword', 'application/octet-stream'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    foreach (['title', 'description', 'subject_id', 'due_date', 'priority', 'status'] as $k) {
        $task[$k] = trim($_POST[$k] ?? '');
    }
    if (textLength($task['title']) < 3 || textLength($task['title']) > 150) {
        $errors[] = 'Title must be 3–150 characters.';
    }
    if ($task['subject_id'] !== '') {
        $check = $pdo->prepare('SELECT id FROM subjects WHERE id = ? AND user_id = ?');
        $check->execute([$task['subject_id'], $user['id']]);
        if (!$check->fetch()) {
            $errors[] = 'Choose a valid subject.';
        }
    }
    if (!validDate($task['due_date'])) {
        $errors[] = 'Enter a valid due date.';
    }
    if (!in_array($task['priority'], ['Low', 'Medium', 'High'], true)) {
        $errors[] = 'Choose a valid priority.';
    }
    if (!in_array($task['status'], ['Pending', 'In Progress', 'Completed'], true)) {
        $errors[] = 'Choose a valid status.';
    }

    $oldAttachment = $task['attachment'] ?? '';
    $attachment = $oldAttachment;
    $newUploadedFile = false;

    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['attachment'];
        if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Attachment must be no larger than 2 MB.';
        } else {
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!isset($allowedMimeByExt[$ext])) {
                $errors[] = 'Allowed files: PDF, PNG, JPG, DOC, DOCX.';
            } else {
                $mimeOk = true;
                if (class_exists('finfo')) {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $detectedMime = $finfo->file($f['tmp_name']);
                    $mimeOk = $detectedMime !== false && in_array($detectedMime, $allowedMimeByExt[$ext], true);
                }
                if (!$mimeOk) {
                    $errors[] = 'File content does not match the allowed file type.';
                } else {
                    $dir = __DIR__ . '/../../uploads';
                    if (!is_dir($dir)) {
                        mkdir($dir, 0775, true);
                    }
                    $attachment = bin2hex(random_bytes(16)) . '.' . $ext;
                    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $attachment)) {
                        $errors[] = 'Unable to save attachment.';
                        $attachment = $oldAttachment;
                    } else {
                        $newUploadedFile = true;
                    }
                }
            }
        }
    }

    if (!$errors) {
        try {
            if ($id !== '') {
                $stmt = $pdo->prepare('UPDATE tasks SET title = ?, description = ?, subject_id = ?, due_date = ?, priority = ?, status = ?, attachment = ? WHERE id = ? AND user_id = ?');
                $stmt->execute([$task['title'], $task['description'] ?: null, $task['subject_id'] ?: null, $task['due_date'], $task['priority'], $task['status'], $attachment ?: null, $id, $user['id']]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO tasks(id, user_id, subject_id, title, description, due_date, priority, status, attachment) VALUES(?,?,?,?,?,?,?,?,?)');
                $stmt->execute([generateId('tsk'), $user['id'], $task['subject_id'] ?: null, $task['title'], $task['description'] ?: null, $task['due_date'], $task['priority'], $task['status'], $attachment ?: null]);
            }
            if ($newUploadedFile && $oldAttachment && $oldAttachment !== $attachment) {
                $oldPath = __DIR__ . '/../../uploads/' . basename($oldAttachment);
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
            setFlash('success', $id ? 'Task updated successfully.' : 'Task created successfully.');
            redirect('pages/tasks/index.php');
        } catch (Throwable $e) {
            if ($newUploadedFile && $attachment) {
                $newPath = __DIR__ . '/../../uploads/' . basename($attachment);
                if (is_file($newPath)) {
                    @unlink($newPath);
                }
            }
            logError($e);
            $errors[] = 'Could not save the task. Please try again.';
        }
    }
}
$pageTitle = $id !== '' ? 'Edit task' : 'Add task';
require __DIR__ . '/../../includes/header.php';
?>
<div class="narrow"><div class="page-heading"><div><span class="eyebrow">TASK DETAILS</span><h1><?= $id !== '' ? 'Edit task' : 'Create a task' ?></h1><p class="muted">Add the details so you can keep your work on track.</p></div><a href="index.php" class="clear-link">← Back</a></div>
<section class="panel form-panel"><?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
<label>Task or assignment title<input name="title" maxlength="150" required value="<?= e($task['title']) ?>" placeholder="e.g. PHP Final Project"></label>
<label>Description<textarea name="description" rows="4" placeholder="Add instructions or notes..."><?= e($task['description']) ?></textarea></label>
<div class="form-grid"><label>Subject<select name="subject_id"><option value="">No subject</option><?php foreach ($subjectRows as $s): ?><option value="<?= e($s['id']) ?>" <?= ((string) $task['subject_id'] === (string) $s['id']) ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
<label>Due date<input type="date" name="due_date" required value="<?= e($task['due_date']) ?>"></label>
<label>Priority<select name="priority"><?php foreach (['Low', 'Medium', 'High'] as $v): ?><option <?= $task['priority'] === $v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
<label>Status<select name="status"><?php foreach (['Pending', 'In Progress', 'Completed'] as $v): ?><option <?= $task['status'] === $v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label></div>
<label>Attachment <span class="muted">(optional, max 2 MB; PDF, image, or document)</span><input type="file" name="attachment" accept=".pdf,.png,.jpg,.jpeg,.doc,.docx"></label>
<?php if (!empty($task['attachment'])): ?><p class="muted">Current file: <?= e($task['attachment']) ?></p><?php endif; ?>
<button class="btn primary" type="submit"><?= $id !== '' ? 'Save changes' : 'Create task' ?></button> <a class="btn secondary" href="index.php">Cancel</a>
</form></section></div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
