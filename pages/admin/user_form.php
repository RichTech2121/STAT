<?php
/** pages/admin/user_form.php - CREATE (no id) and UPDATE (?id=) an account. */
require_once __DIR__ . '/../../includes/auth.php';
requireRole('admin');

$me     = currentUser();
$userId = toId($_GET['id'] ?? $_POST['id'] ?? '');
$isEdit = $userId !== ''; 
$isSelf = $isEdit && $userId === $me['id'];
$errors = [];
$values = ['full_name' => '', 'email' => '', 'role' => 'student'];

try {
    $pdo = getConnection();

    if ($isEdit) {
        $stmt = $pdo->prepare('SELECT full_name, email, role FROM users WHERE id = :id');
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        if (!$row) {                              // edge case: record not found
            setFlash('error', 'That account could not be found.');
            redirect('/pages/admin/users.php');
        }
        $values = $row;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrf()) {
            $errors['form'] = 'Your session expired. Please submit the form again.';
        }
        $values['full_name'] = postParam('full_name');
        $values['email']     = strtolower(postParam('email'));
        // An admin cannot change their own role (prevents locking everyone out).
        $values['role']      = $isSelf ? 'admin' : postParam('role');
        $password            = (string) ($_POST['password'] ?? '');

        if ($msg = validateText($values['full_name'], 'Full name', 2, 100)) {
            $errors['full_name'] = $msg;
        } elseif (!preg_match("/^[\p{L}][\p{L}\s.'-]*$/u", $values['full_name'])) {
            $errors['full_name'] = 'Full name can only use letters, spaces, dots, apostrophes, and hyphens.';
        }
        if ($msg = validateEmailAddress($values['email'])) {
            $errors['email'] = $msg;
        }
        if (!in_array($values['role'], ROLES, true)) {
            $errors['role'] = 'Choose admin or student.';
        }
        // Password is required for new accounts; optional when editing (blank = keep current).
        if (!$isEdit || $password !== '') {
            if ($msg = validatePassword($password, $password)) {
                $errors['password'] = $msg;
            }
        }

        if (!$errors) {
            $dup = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email AND id <> :id');
            $dup->execute([':email' => $values['email'], ':id' => $userId]);
            if ($dup->fetchColumn() > 0) {
                $errors['email'] = 'Another account already uses this email.';
            }
        }

        if (!$errors) {
            if ($isEdit) {
                $sql    = 'UPDATE users SET full_name = :name, email = :email, role = :role' . ($password !== '' ? ', password = :hash' : '') . ' WHERE id = :id';
                $params = [':name' => $values['full_name'], ':email' => $values['email'], ':role' => $values['role'], ':id' => $userId];
            } else {
                $sql    = 'INSERT INTO users (id, full_name, email, role, password, is_approved) VALUES (:id, :name, :email, :role, :hash, 1)';
                $params = [':id' => generateId('usr'), ':name' => $values['full_name'], ':email' => $values['email'], ':role' => $values['role']];
            }
            if ($password !== '') {
                $params[':hash'] = password_hash($password, PASSWORD_DEFAULT);
            }
            $pdo->prepare($sql)->execute($params);

            // Keep the session name/email current if the admin edited their own account.
            if ($isSelf) {
                $_SESSION['user']['full_name'] = $values['full_name'];
                $_SESSION['user']['email'] = $values['email'];
            }
            logActivity($me['id'], $isEdit ? 'account_updated' : 'account_created', $values['email']);
            setFlash('success', $isEdit ? 'Account updated.' : 'Account created.');
            redirect('/pages/admin/users.php');
        }
    }
} catch (PDOException $error) {
    logError('admin/user_form.php', $error);
    $errors['form'] = $error->getCode() === '23000'
        ? 'Another account already uses this email.'
        : 'We could not save the account right now. Please try again later.';
}

$pageTitle = $isEdit ? 'Edit account' : 'Add account';
require __DIR__ . '/../../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= $isEdit ? 'Edit account' : 'Add account' ?></h1>
        <p class="muted"><a href="<?= BASE_URL ?>/pages/admin/users.php">&larr; Back to accounts</a></p>
    </div>
</div>

<?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>

<section class="panel narrow-panel">
    <form method="post" novalidate>
        <?= csrfField() ?>
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $userId ?>"><?php endif; ?>

        <div class="field <?= isset($errors['full_name']) ? 'has-error' : '' ?>">
            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" maxlength="100" required value="<?= e($values['full_name']) ?>">
            <?php if (isset($errors['full_name'])): ?><p class="error-text"><?= e($errors['full_name']) ?></p><?php endif; ?>
        </div>

        <div class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="190" required value="<?= e($values['email']) ?>">
            <?php if (isset($errors['email'])): ?><p class="error-text"><?= e($errors['email']) ?></p><?php endif; ?>
        </div>

        <div class="field <?= isset($errors['role']) ? 'has-error' : '' ?>">
            <label for="role">Role</label>
            <select id="role" name="role" <?= $isSelf ? 'disabled' : '' ?>>
                <?php foreach (ROLES as $r): ?>
                    <option value="<?= e($r) ?>" <?= $values['role'] === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($isSelf): ?><p class="hint">You cannot change your own role.</p><?php endif; ?>
            <?php if (isset($errors['role'])): ?><p class="error-text"><?= e($errors['role']) ?></p><?php endif; ?>
        </div>

        <div class="field <?= isset($errors['password']) ? 'has-error' : '' ?>">
            <label for="password"><?= $isEdit ? 'New password' : 'Password' ?></label>
            <input type="password" id="password" name="password" autocomplete="new-password" <?= $isEdit ? '' : 'required' ?>>
            <p class="hint"><?= $isEdit ? 'Leave blank to keep the current password. ' : '' ?>At least 8 characters, with a letter and a number.</p>
            <?php if (isset($errors['password'])): ?><p class="error-text"><?= e($errors['password']) ?></p><?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn"><?= $isEdit ? 'Save changes' : 'Create account' ?></button>
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/pages/admin/users.php">Cancel</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
