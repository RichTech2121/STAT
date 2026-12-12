<?php
require_once __DIR__.'/../../includes/auth.php'; requireRole('admin');
$id=toId($_GET['id'] ?? ''); if(!$id){setFlash('error','Invalid student.');redirect('pages/admin/index.php');}
$st=$pdo->prepare("SELECT id,full_name,email FROM users WHERE id=? AND role='student'");$st->execute([$id]);$student=$st->fetch();
if(!$student){setFlash('error','Student not found.');redirect('pages/admin/index.php');}
$st=$pdo->prepare("SELECT t.*,s.name subject_name FROM tasks t LEFT JOIN subjects s ON s.id=t.subject_id AND s.user_id=t.user_id WHERE t.user_id=? ORDER BY t.due_date,t.created_at DESC");$st->execute([$id]);$tasks=$st->fetchAll();
$c=['Pending'=>0,'In Progress'=>0,'Completed'=>0];foreach($tasks as $t){if(isset($c[$t['status']]))$c[$t['status']]++;}
$pageTitle='Student Tasks';require __DIR__.'/../../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">STUDENT TASK MONITORING</span><h1><?= e($student['full_name']) ?></h1><p class="muted"><?= e($student['email']) ?></p></div><a class="btn secondary" href="index.php">← Back to Students</a></div>
<section class="stats-grid"><article class="stat-card"><small>Total Tasks</small><strong><?= count($tasks) ?></strong></article><article class="stat-card"><small>Pending</small><strong><?= $c['Pending'] ?></strong></article><article class="stat-card"><small>In Progress</small><strong><?= $c['In Progress'] ?></strong></article><article class="stat-card"><small>Completed</small><strong><?= $c['Completed'] ?></strong></article></section>
<section class="panel"><h2>Tasks Created by <?= e($student['full_name']) ?></h2>
<?php if(!$tasks): ?><div class="empty"><h3>No tasks yet</h3><p>This student has not created any assignments.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Task</th><th>Subject</th><th>Due Date</th><th>Priority</th><th>Status</th><th>Attachment</th><th>Created</th></tr></thead><tbody>
<?php foreach($tasks as $t): $status=taskStatus($t['due_date'],$t['status']); ?><tr><td><strong><?= e($t['title']) ?></strong><small class="cell-sub"><?= e($t['description']??'') ?></small></td><td><?= e($t['subject_name']??'—') ?></td><td><?= date('M j, Y',strtotime($t['due_date'])) ?></td><td><?= e($t['priority']) ?></td><td><span class="pill <?= strtolower(str_replace(' ','-',$status)) ?>"><?= e($status) ?></span></td><td><?php if($t['attachment']): ?><a href="download_attachment.php?id=<?= e($t['id']) ?>">Download</a><?php else: ?>—<?php endif; ?></td><td><?= date('M j, Y',strtotime($t['created_at'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></section><?php require __DIR__.'/../../includes/footer.php'; ?>
