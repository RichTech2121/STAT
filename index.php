<?php
require_once __DIR__ . '/includes/auth.php';
if (currentUser()) redirect(currentUser()['role'] === 'admin' ? 'pages/admin/index.php' : 'pages/dashboard.php');
$pageTitle = 'Organize your academic life';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="hero-copy">
    <span class="eyebrow">YOUR ACADEMIC PRODUCTIVITY PARTNER</span>
    <h1>Every assignment.<br><span>Right on track.</span></h1>
    <p>Keep your schoolwork organized, stay ahead of deadlines, and see your progress in one simple workspace.</p>
    <div class="hero-actions"><a class="btn primary" href="<?= e(BASE_URL) ?>/pages/register.php">Create free account</a><a class="btn secondary" href="<?= e(BASE_URL) ?>/pages/login.php">I already have an account</a></div>
    <div class="hero-note">✓ Track deadlines &nbsp; ✓ Organize by subject &nbsp; ✓ Monitor progress</div>
  </div>
</section>
<section class="features">
  <article><div class="feature-icon">▦</div><h3>Organize tasks</h3><p>Keep assignments and projects in one place, grouped by subject.</p></article>
  <article><div class="feature-icon">◷</div><h3>Never miss a deadline</h3><p>See due dates and quickly identify overdue work.</p></article>
  <article><div class="feature-icon">↗</div><h3>Track your progress</h3><p>Update task status and monitor your completed work.</p></article>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
