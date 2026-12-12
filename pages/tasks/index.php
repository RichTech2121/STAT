
<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('student');
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'quick_status') {
    verifyCsrf();

    $taskId = toId($_POST['task_id'] ?? '');
    $newStatus = $_POST['status'] ?? '';

    if ($taskId !== '' && in_array($newStatus, ['Pending', 'In Progress', 'Completed'], true)) {
        try {
            $u = $pdo->prepare(
                'UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?'
            );
            $u->execute([$newStatus, $taskId, $user['id']]);
            setFlash('success', 'Task status updated.');
        } catch (Throwable $e) {
            logError($e);
            setFlash('error', 'Could not update task status.');
        }
    }

    $qs = !empty($_SERVER['QUERY_STRING'])
        ? ('?' . $_SERVER['QUERY_STRING'])
        : '';

    redirect('pages/tasks/index.php' . $qs);
}

$q = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');
$priority = trim($_GET['priority'] ?? '');

/*
 * FIX:
 * Keep an empty subject ID as an empty string.
 * Do not convert it to 0 because subject IDs use values like sub_1.
 */
$subjectId = toId($_GET['subject_id'] ?? '');

$sql = "
    SELECT t.*, s.name AS subject_name
    FROM tasks t
    LEFT JOIN subjects s ON s.id = t.subject_id
    WHERE t.user_id = ?
";

$params = [$user['id']];

if ($q !== '') {
    $sql .= " AND (
        t.title LIKE ?
        OR t.description LIKE ?
        OR s.name LIKE ?
    )";

    array_push(
        $params,
        "%$q%",
        "%$q%",
        "%$q%"
    );
}

if ($status === 'Overdue') {
    $sql .= " AND t.status <> 'Completed'
              AND t.due_date < CURDATE()";
} elseif (in_array($status, ['Pending', 'In Progress', 'Completed'], true)) {
    $sql .= " AND t.status = ?";
    $params[] = $status;
}

if (in_array($priority, ['Low', 'Medium', 'High'], true)) {
    $sql .= " AND t.priority = ?";
    $params[] = $priority;
}

/*
 * Only filter by subject when a specific subject is selected.
 * All subjects means no subject condition.
 */
if ($subjectId !== '') {
    $sql .= " AND t.subject_id = ?";
    $params[] = $subjectId;
}

$sql .= "
    ORDER BY
        (t.status = 'Completed') ASC,
        t.due_date ASC
";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tasks = $stmt->fetchAll();

    $subStmt = $pdo->prepare(
        'SELECT id, name, code
         FROM subjects
         WHERE user_id = ?
         ORDER BY name'
    );

    $subStmt->execute([$user['id']]);
    $subjects = $subStmt->fetchAll();

} catch (Throwable $e) {
    logError($e);

    $tasks = [];
    $subjects = [];

    setFlash('error', 'Could not load tasks.');
}

$tabs = ['', 'Pending', 'In Progress', 'Completed', 'Overdue'];

$pageTitle = 'My Tasks';

require __DIR__ . '/../../includes/header.php';
?>

<div class="page-heading">
    <div>
        <span class="eyebrow">STAY ORGANIZED</span>
        <h1>My tasks</h1>
        <p class="muted">
            Search, filter by subject or priority, and update progress in one click.
        </p>
    </div>

    <div class="heading-actions">
        <a class="btn secondary" href="export.php">↓ Export CSV</a>
        <a class="btn primary" href="form.php">＋ Add a task</a>
    </div>
</div>

<section class="panel">

    <div class="status-tabs" role="tablist">
        <?php foreach ($tabs as $tab):
            $label = $tab === '' ? 'All' : $tab;

            $tabQuery = http_build_query(array_filter([
                'q' => $q,
                'status' => $tab,
                'priority' => $priority,
                'subject_id' => $subjectId,
            ], static fn($v) => $v !== ''));
        ?>

            <a
                href="index.php<?= $tabQuery ? '?' . e($tabQuery) : '' ?>"
                class="status-tab <?= $status === $tab ? 'active' : '' ?>"
            >
                <?= e($label) ?>
            </a>

        <?php endforeach; ?>
    </div>

    <form class="filter-bar" method="get">

        <input
            type="text"
            name="q"
            value="<?= e($q) ?>"
            placeholder="Search task or subject..."
        >

        <select name="subject_id">
            <option value="">All subjects</option>

            <?php foreach ($subjects as $sub): ?>
                <option
                    value="<?= e($sub['id']) ?>"
                    <?= $subjectId === $sub['id'] ? 'selected' : '' ?>
                >
                    <?= e(
                        ($sub['code'] ? $sub['code'] . ' · ' : '')
                        . $sub['name']
                    ) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <select name="priority">
            <option value="">All priorities</option>

            <?php foreach (['High', 'Medium', 'Low'] as $p): ?>
                <option
                    value="<?= e($p) ?>"
                    <?= $priority === $p ? 'selected' : '' ?>
                >
                    <?= e($p) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <?php if ($status !== ''): ?>
            <input
                type="hidden"
                name="status"
                value="<?= e($status) ?>"
            >
        <?php endif; ?>

        <button class="btn secondary" type="submit">
            Filter
        </button>

        <a href="index.php" class="clear-link">Reset</a>

    </form>

    <?php if (!$tasks): ?>

        <div class="empty">
            <h3>No matching tasks</h3>
            <p>Try clearing your filters or add a new assignment.</p>
            <a class="btn primary" href="form.php">＋ Add a task</a>
        </div>

    <?php else: ?>

        <p class="muted result-count">
            Showing <?= count($tasks) ?>
            task<?= count($tasks) === 1 ? '' : 's' ?>
        </p>

        <div class="table-wrap">
            <table>

                <thead>
                    <tr>
                        <th>Task</th>
                        <th>Subject</th>
                        <th>Due date</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($tasks as $t):
                        $st = taskStatus($t['due_date'], $t['status']);
                        $due = dueBadge($t['due_date'], $t['status']);
                    ?>

                        <tr class="<?= $st === 'Overdue' ? 'row-overdue' : '' ?>">

                            <td>
                                <a
                                    class="task-link"
                                    href="view.php?id=<?= e($t['id']) ?>"
                                >
                                    <?= e($t['title']) ?>
                                </a>

                                <?php if (!empty($t['attachment'])): ?>
                                    <span class="attach-dot" title="Has attachment">
                                        📎
                                    </span>
                                <?php endif; ?>

                                <small class="cell-sub">
                                    <?= e($t['description'] ?? '') ?>
                                </small>
                            </td>

                            <td>
                                <?= e($t['subject_name'] ?? '—') ?>
                            </td>

                            <td>
                                <div>
                                    <?= date('M j, Y', strtotime($t['due_date'])) ?>
                                </div>

                                <span class="due-tag <?= e($due['class']) ?>">
                                    <?= e($due['label']) ?>
                                </span>
                            </td>

                            <td>
                                <span class="pill priority-<?= strtolower($t['priority']) ?>">
                                    <?= e($t['priority']) ?>
                                </span>
                            </td>

                            <td>
                                <form method="post" class="inline-status-form">

                                    <input
                                        type="hidden"
                                        name="csrf"
                                        value="<?= e(csrfToken()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="quick_status"
                                    >

                                    <input
                                        type="hidden"
                                        name="task_id"
                                        value="<?= e($t['id']) ?>"
                                    >

                                    <select
                                        name="status"
                                        class="status-select status-<?= strtolower(str_replace(' ', '-', $st)) ?>"
                                        onchange="this.form.submit()"
                                        aria-label="Change status for <?= e($t['title']) ?>"
                                    >

                                        <?php foreach (['Pending', 'In Progress', 'Completed'] as $opt): ?>
                                            <option
                                                value="<?= e($opt) ?>"
                                                <?= $t['status'] === $opt ? 'selected' : '' ?>
                                            >
                                                <?= e($opt) ?>
                                            </option>
                                        <?php endforeach; ?>

                                    </select>

                                </form>
                            </td>

                            <td class="actions">
                                <a href="form.php?id=<?= e($t['id']) ?>">Edit</a>
                                <a href="view.php?id=<?= e($t['id']) ?>">View</a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>
        </div>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
