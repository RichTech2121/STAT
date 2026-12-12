<?php
/** pages/subjects/form.php - CREATE (no id) and UPDATE (?id=) a subject. */
require_once __DIR__ . '/../../includes/auth.php';
requireRole('student');

$user      = currentUser();
$subjectId = toId($_GET['id'] ?? $_POST['id'] ?? '');
$isEdit    = $subjectId !== '';
$errors    = [];
$values    = ['name' => '', 'code' => ''];

try {
    $pdo = getConnection();

    if ($isEdit) {
        $stmt = $pdo->prepare('SELECT name, code FROM subjects WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $subjectId, ':uid' => $user['id']]);
        $row = $stmt->fetch();
        if (!$row) {                              // edge case: record not found
            setFlash('error', 'That subject could not be found.');
            redirect('/pages/subjects/');
        }
        $values = ['name' => $row['name'], 'code' => (string) $row['code']];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrf()) {
            $errors['form'] = 'Your session expired. Please submit the form again.';
        }
        $values['name'] = postParam('name');
        $values['code'] = strtoupper(postParam('code'));

        if ($msg = validateText($values['name'], 'Subject name', 2, 100)) {
            $errors['name'] = $msg;
        }
        if ($msg = validateText($values['code'], 'Subject code', 2, 30, false)) {
            $errors['code'] = $msg;
        } elseif ($values['code'] !== '' && !preg_match('/^[A-Z0-9 -]+$/', $values['code'])) {
            $errors['code'] = 'Subject code can only use letters, numbers, spaces, and hyphens.';
        }

        if (!$errors) {
            // Duplicate check (same student, same subject name)
            $dup = $pdo->prepare('SELECT COUNT(*) FROM subjects WHERE user_id = :uid AND name = :name AND id <> :id');
            $dup->execute([':uid' => $user['id'], ':name' => $values['name'], ':id' => $subjectId]);
            if ($dup->fetchColumn() > 0) {
                $errors['name'] = 'You already have a subject with this name.';
            }
        }

        if (!$errors) {
            $code = $values['code'] !== '' ? $values['code'] : null;
            if ($isEdit) {
                $pdo->prepare('UPDATE subjects SET name = :name, code = :code WHERE id = :id AND user_id = :uid')
                    ->execute([':name' => $values['name'], ':code' => $code, ':id' => $subjectId, ':uid' => $user['id']]);
            } else {
                $pdo->prepare('INSERT INTO subjects (id, user_id, name, code) VALUES (:id, :uid, :name, :code)')
                    ->execute([':id' => generateId('sub'), ':uid' => $user['id'], ':name' => $values['name'], ':code' => $code]);
            }
            logActivity($user['id'], $isEdit ? 'subject_updated' : 'subject_created', $values['name']);
            setFlash('success', $isEdit ? 'Subject updated.' : 'Subject added.');
            redirect('/pages/subjects/');
        }
    }
} catch (PDOException $error) {
    logError('subjects/form.php', $error);
    $errors['form'] = $error->getCode() === '23000'
        ? 'You already have a subject with this name.'
        : 'We could not save the subject right now. Please try again later.';
}

$pageTitle = $isEdit ? 'Edit subject' : 'Add subject';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= $isEdit ? 'Edit subject' : 'Add subject' ?></h1>
        <p class="muted"><a href="<?= BASE_URL ?>/pages/subjects/">&larr; Back to subjects</a></p>
    </div>
</div>

<?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>

<section class="panel narrow-panel">
    <form method="post" novalidate>
        <?= csrfField() ?>
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= e($subjectId) ?>"><?php endif; ?>

        <div class="field <?= isset($errors['name']) ? 'has-error' : '' ?>">
            <label for="name">Subject name</label>
            <input type="text" id="name" name="name" maxlength="100" required value="<?= e($values['name']) ?>">
            <?php if (isset($errors['name'])): ?><p class="error-text"><?= e($errors['name']) ?></p><?php endif; ?>
        </div>

        <div class="field <?= isset($errors['code']) ? 'has-error' : '' ?>">
            <label for="code">Subject code <span class="muted">(optional)</span></label>
            <input type="text" id="code" name="code" maxlength="30" value="<?= e($values['code']) ?>" placeholder="WS101">
            <?php if (isset($errors['code'])): ?><p class="error-text"><?= e($errors['code']) ?></p><?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn"><?= $isEdit ? 'Save changes' : 'Add subject' ?></button>
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/pages/subjects/">Cancel</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
