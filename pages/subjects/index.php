
<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('student');

$user = currentUser();
$error = '';

// TASK STATUS FILTER
$statusFilter = $_GET['task_status'] ?? '';

$allowedStatuses = [
    '',
    'Pending',
    'In Progress',
    'Completed'
];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

// HANDLE POST REQUESTS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action = $_POST['action'] ?? 'create';

    // DELETE SUBJECT
    if ($action === 'delete') {
        $subId = toId($_POST['subject_id'] ?? '');

        if ($subId !== '') {
            try {
                $pdo->beginTransaction();

                $check = $pdo->prepare(
                    'SELECT id FROM subjects
                     WHERE id = ? AND user_id = ?
                     FOR UPDATE'
                );

                $check->execute([$subId, $user['id']]);

                if (!$check->fetch()) {
                    $pdo->rollBack();
                    setFlash('error', 'Subject not found.');
                } else {
                    $pending = $pdo->prepare(
                        "SELECT COUNT(*)
                         FROM tasks
                         WHERE subject_id = ?
                         AND user_id = ?
                         AND status = 'Pending'"
                    );

                    $pending->execute([$subId, $user['id']]);
                    $pendingCount = (int)$pending->fetchColumn();

                    if ($pendingCount > 0) {
                        $pdo->rollBack();

                        setFlash(
                            'error',
                            "Cannot delete this subject. It has "
                            . $pendingCount
                            . " pending task(s). Complete or remove them first."
                        );
                    } else {
                        $delete = $pdo->prepare(
                            'DELETE FROM subjects
                             WHERE id = ? AND user_id = ?'
                        );

                        $delete->execute([$subId, $user['id']]);
                        $pdo->commit();

                        setFlash('success', 'Subject deleted.');
                    }
                }

            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                logError($e);
                setFlash('error', 'Could not delete subject.');
            }
        }

        redirect('pages/subjects/index.php');
    }

    // ADD SUBJECT
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $code = trim($_POST['code'] ?? '');

        if (textLength($name) < 2 || textLength($name) > 100) {
            $error = 'Subject name must be 2–100 characters.';
        } elseif (textLength($code) > 30) {
            $error = 'Subject code must not exceed 30 characters.';
        } elseif ($code === '') {
            $error = 'Subject code is required.';
        } else {
            try {
                $insert = $pdo->prepare(
                    'INSERT INTO subjects (id, user_id, name, code)
                     VALUES (?, ?, ?, ?)'
                );

                $insert->execute([
                    generateId('sub'),
                    $user['id'],
                    $name,
                    $code
                ]);

                setFlash('success', 'Subject added.');
                redirect('pages/subjects/index.php');

            } catch (Throwable $e) {
                logError($e);
                $error = 'Could not add subject. It may already exist.';
            }
        }
    }
}

// GET SUBJECTS AND TASK COUNTS
$sql = "
    SELECT
        s.*,
        COUNT(t.id) AS task_count,
        COALESCE(SUM(t.status = 'Completed'), 0) AS done_count,
        COALESCE(SUM(t.status = 'Pending'), 0) AS pending_count,
        COALESCE(SUM(t.status = 'In Progress'), 0) AS progress_count
    FROM subjects s
    LEFT JOIN tasks t
        ON t.subject_id = s.id
        AND t.user_id = s.user_id
    WHERE s.user_id = ?
";

$params = [$user['id']];

// Show subjects that have at least one task with selected status.
if ($statusFilter !== '') {
    $sql .= "
        AND EXISTS (
            SELECT 1
            FROM tasks ft
            WHERE ft.subject_id = s.id
              AND ft.user_id = s.user_id
              AND ft.status = ?
        )
    ";

    $params[] = $statusFilter;
}

$sql .= "
    GROUP BY s.id
    ORDER BY s.name ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$subjects = $stmt->fetchAll();

$pageTitle = 'Subjects';

require __DIR__ . '/../../includes/header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">ORGANIZE BY CLASS</span>
        <h1>My subjects</h1>
        <p class="muted">
            Group your assignments by course, filter by task status,
            or remove old subjects.
        </p>
    </div>
</div>

<div class="subject-layout">

    <!-- ADD SUBJECT -->
    <section class="panel">

        <h2>Add a subject</h2>

        <?php if ($error): ?>
            <div class="alert error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <?= csrfField() ?>

            <input type="hidden" name="action" value="create">

            <label>
                Subject name
                <input
                    name="name"
                    maxlength="100"
                    required
                    placeholder="e.g. Web Systems"
                >
            </label>

            <label>
                Subject code
                <span class="muted">(required)</span>
                <input
                    name="code"
                    maxlength="30"
                    required
                    placeholder="e.g. WS101"
                >
            </label>

            <button class="btn primary" type="submit">
                Add subject
            </button>

        </form>

    </section>

    <!-- SUBJECT LIST -->
    <section class="panel">

        <h2>
            Your subjects (<?= count($subjects) ?>)
        </h2>

        <!-- TASK STATUS FILTER -->
        <div class="subject-status-filter">

            <form method="get" class="subject-status-form">

                <label for="task_status">
                    Filter by task status
                </label>

                <div class="subject-filter-controls">

                    <select
                        name="task_status"
                        id="task_status"
                        onchange="this.form.submit()"
                    >
                        <option value=""
                            <?= $statusFilter === '' ? 'selected' : '' ?>>
                            All Subjects
                        </option>

                        <option value="Pending"
                            <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>
                            Pending
                        </option>

                        <option value="In Progress"
                            <?= $statusFilter === 'In Progress' ? 'selected' : '' ?>>
                            In Progress
                        </option>

                        <option value="Completed"
                            <?= $statusFilter === 'Completed' ? 'selected' : '' ?>>
                            Completed
                        </option>
                    </select>

                    <?php if ($statusFilter !== ''): ?>
                        <a
                            href="index.php"
                            class="subject-filter-reset"
                        >
                            Reset
                        </a>
                    <?php endif; ?>

                </div>

            </form>

        </div>

        <?php if (!$subjects): ?>

            <div class="empty">
                <h3>No matching subjects</h3>
                <p>
                    No subjects have
                    <?= e($statusFilter) ?> tasks.
                </p>

                <a href="index.php" class="btn secondary">
                    Show all subjects
                </a>
            </div>

        <?php else: ?>

            <?php foreach ($subjects as $sub): ?>

                <div class="subject-row">

                    <!-- SUBJECT AVATAR -->
                    <div class="subject-avatar">
                        <?= e(strtoupper(mb_substr($sub['name'], 0, 1))) ?>
                    </div>

                    <!-- SUBJECT INFORMATION -->
                    <div class="subject-info">

                        <a
                            class="task-link"
                            href="../tasks/index.php?subject_id=<?= e($sub['id']) ?>"
                        >
                            <b><?= e($sub['name']) ?></b>
                        </a>

                        <small class="cell-sub">
                            <?= e($sub['code'] ?? 'No course code') ?>
                            ·
                            <?= (int)$sub['done_count'] ?>
                            /
                            <?= (int)$sub['task_count'] ?>
                            done
                        </small>

                        <?php if ((int)$sub['pending_count'] > 0): ?>
                            <small class="subject-pending-count">
                                <?= (int)$sub['pending_count'] ?>
                                pending task(s)
                            </small>
                        <?php endif; ?>

                        <?php if ((int)$sub['progress_count'] > 0): ?>
                            <small class="subject-progress-count">
                                <?= (int)$sub['progress_count'] ?>
                                in-progress task(s)
                            </small>
                        <?php endif; ?>

                    </div>

                    <!-- SUBJECT ACTIONS -->
                    <div class="subject-actions">

                        <a
                            class="btn small secondary"
                            href="../tasks/form.php?subject_id=<?= e($sub['id']) ?>"
                        >
                            ＋ Task
                        </a>

                        <?php if ((int)$sub['pending_count'] > 0): ?>

                            <button
                                class="btn small danger"
                                type="button"
                                disabled
                                title="Complete or remove pending tasks before deleting."
                                style="opacity:0.5; cursor:not-allowed;"
                            >
                                Delete
                            </button>

                        <?php else: ?>

                            <form
                                method="post"
                                class="inline-delete"
                                data-confirm="Delete this subject? Assigned tasks will remain as unassigned."
                            >

                                <?= csrfField() ?>

                                <input
                                    type="hidden"
                                    name="action"
                                    value="delete"
                                >

                                <input
                                    type="hidden"
                                    name="subject_id"
                                    value="<?= e($sub['id']) ?>"
                                >

                                <button
                                    class="btn small danger"
                                    type="submit"
                                >
                                    Delete
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
