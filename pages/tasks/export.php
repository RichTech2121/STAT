<?php
require_once __DIR__ . '/../../includes/auth.php';
requireRole('student');
$user = currentUser();

$stmt = $pdo->prepare('SELECT t.title, s.name AS subject, t.description, t.due_date, t.priority, t.status FROM tasks t LEFT JOIN subjects s ON s.id = t.subject_id WHERE t.user_id = ? ORDER BY t.due_date');
$stmt->execute([$user['id']]);

function csvSafe(?string $val): string {
    $s = (string) ($val ?? '');
    if ($s !== '' && preg_match('/^[=+\-@\t\r]/', $s)) {
        return "'" . $s;
    }
    return $s;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="stat-tasks.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Task', 'Subject', 'Description', 'Due date', 'Priority', 'Status']);
while ($r = $stmt->fetch()) {
    fputcsv($out, array_map('csvSafe', $r));
}
fclose($out);
exit;
