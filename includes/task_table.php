<?php
/**
 * includes/task_table.php - the task list table.
 * Expects: $tasks, $showStudent (bool), $canEdit (bool), $hasFilters (bool).
 */
?>
<?php if (!$tasks): ?>
    <div class="empty">
        <p><?= $hasFilters ? 'No tasks match your search or filters.' : 'There are no tasks to show yet.' ?></p>
        <?php if ($canEdit && !$hasFilters): ?>
            <a class="btn" href="<?= BASE_URL ?>/pages/tasks/form.php">Add your first task</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p class="muted small"><?= count($tasks) ?> task<?= count($tasks) === 1 ? '' : 's' ?></p>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Task</th>
                <?php if ($showStudent): ?><th>Student</th><?php endif; ?>
                <th>Subject</th>
                <th>Due</th>
                <th>Priority</th>
                <th>Status</th>
                <th class="actions-col">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($tasks as $task): ?>
                <tr class="<?= isOverdue($task['due_date'], $task['status']) ? 'is-overdue' : '' ?>">
                    <td>
                        <a class="task-title" href="<?= BASE_URL ?>/pages/tasks/view.php?id=<?= e($task['id']) ?>"><?= e($task['title']) ?></a>
                        <?php if ($task['attachment']): ?><span class="muted small"> &middot; has attachment</span><?php endif; ?>
                    </td>
                    <?php if ($showStudent): ?><td><?= e($task['student_name']) ?></td><?php endif; ?>
                    <td><?= e($task['subject_code'] ? $task['subject_code'] : $task['subject_name']) ?></td>
                    <td>
                        <?= e(formatDate($task['due_date'])) ?><br>
                        <small class="<?= isOverdue($task['due_date'], $task['status']) ? 'overdue-text' : 'muted' ?>"><?= e(dueLabel($task['due_date'], $task['status'])) ?></small>
                    </td>
                    <td><?= priorityBadge($task['priority']) ?></td>
                    <td>
                        <?php if ($canEdit): ?>
                            <form method="post" action="<?= BASE_URL ?>/pages/tasks/status.php" class="status-form">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= e($task['id']) ?>">
                                <input type="hidden" name="back" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                                <label class="sr-only" for="st-<?= e($task['id']) ?>">Status for <?= e($task['title']) ?></label>
                                <select id="st-<?= e($task['id']) ?>" name="status">
                                    <?php foreach (STATUSES as $s): ?>
                                        <option value="<?= e($s) ?>" <?= $task['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-small btn-ghost">Save</button>
                            </form>
                        <?php else: ?>
                            <?= statusBadge($task['status']) ?>
                        <?php endif; ?>
                    </td>
                    <td class="actions-col">
                        <a href="<?= BASE_URL ?>/pages/tasks/view.php?id=<?= e($task['id']) ?>">View</a>
                        <?php if ($canEdit): ?>
                            <a href="<?= BASE_URL ?>/pages/tasks/form.php?id=<?= e($task['id']) ?>">Edit</a>
                            <form method="post" action="<?= BASE_URL ?>/pages/tasks/delete.php" class="inline-form"
                                  data-confirm="Delete &quot;<?= e($task['title']) ?>&quot;? This cannot be undone.">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= e($task['id']) ?>">
                                <button type="submit" class="btn-link danger">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
