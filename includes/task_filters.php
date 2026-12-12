<?php
/**
 * includes/task_filters.php - search and filter bar (uses GET).
 * Expects: $filters, $subjectOptions (id => label), $studentOptions (id => name, or null),
 *          $exportUrl (CSV link, built from the same filters).
 */
?>
<form method="get" class="filters" role="search">
    <div class="field grow">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Title, description, subject<?= $studentOptions !== null ? ', student' : '' ?>">
    </div>

    <div class="field">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All</option>
            <?php foreach (STATUSES as $s): ?>
                <option value="<?= e($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="field">
        <label for="priority">Priority</label>
        <select id="priority" name="priority">
            <option value="">All</option>
            <?php foreach (PRIORITIES as $p): ?>
                <option value="<?= e($p) ?>" <?= $filters['priority'] === $p ? 'selected' : '' ?>><?= e($p) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <?php if ($studentOptions !== null): ?>
        <div class="field">
            <label for="user_id">Student</label>
            <select id="user_id" name="user_id">
                <option value="">All</option>
                <?php foreach ($studentOptions as $id => $name): ?>
                    <option value="<?= $id ?>" <?= $filters['user_id'] === $id ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php else: ?>
        <div class="field">
            <label for="subject_id">Subject</label>
            <select id="subject_id" name="subject_id">
                <option value="">All</option>
                <?php foreach ($subjectOptions as $id => $label): ?>
                    <option value="<?= $id ?>" <?= $filters['subject_id'] === $id ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>

    <div class="field">
        <label for="sort">Sort by</label>
        <select id="sort" name="sort">
            <option value="due_asc"  <?= $filters['sort'] === 'due_asc' ? 'selected' : '' ?>>Due date (soonest)</option>
            <option value="due_desc" <?= $filters['sort'] === 'due_desc' ? 'selected' : '' ?>>Due date (latest)</option>
            <option value="priority" <?= $filters['sort'] === 'priority' ? 'selected' : '' ?>>Priority</option>
            <option value="newest"   <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Recently added</option>
        </select>
    </div>

    <div class="filter-actions">
        <button type="submit" class="btn">Apply</button>
        <a class="btn btn-ghost" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Clear</a>
        <?php if (!$showStudent): ?><a class="btn btn-ghost" href="<?= e($exportUrl) ?>">Export CSV</a><?php endif; ?>
    </div>
</form>
