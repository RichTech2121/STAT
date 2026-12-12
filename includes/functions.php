<?php
declare(strict_types=1);

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl = preg_replace('#/(pages|includes|config)(/.*)?$#', '', $scriptDir);
$baseUrl = rtrim((string) $baseUrl, '/');
if (!defined('BASE_URL')) define('BASE_URL', $baseUrl);

const ROLES = ['admin', 'student'];
const STATUSES = ['Pending', 'In Progress', 'Completed'];
const PRIORITIES = ['Low', 'Medium', 'High'];
if (!defined('UPLOAD_DIR')) define('UPLOAD_DIR', __DIR__ . '/../uploads/');

function e($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
function redirect(string $path): never {
    if (preg_match('#^https?://#i', $path)) { header('Location: '.$path); exit; }
    $path = '/' . ltrim($path, '/');
    header('Location: ' . (BASE_URL !== '' ? BASE_URL : '') . $path);
    exit;
}
function setFlash(string $type, string $message): void { $_SESSION['flash'] = ['type'=>$type, 'message'=>$message]; }
function getFlash(): ?array { $v=$_SESSION['flash']??null; unset($_SESSION['flash']); return $v; }
function csrfToken(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrfField(): string { return '<input type="hidden" name="csrf" value="'.e(csrfToken()).'">'; }
function verifyCsrf(?string $token = null): bool {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return true;
    $explicit = func_num_args() > 0;
    $candidate = $explicit ? (string)$token : (string)($_POST['csrf'] ?? $_POST['csrf_token'] ?? '');
    $ok = isset($_SESSION['csrf']) && $candidate !== '' && hash_equals((string)$_SESSION['csrf'], $candidate);
    if (!$ok && !$explicit) { http_response_code(403); exit('Invalid request token. Please go back and try again.'); }
    return $ok;
}
function requirePostWithCsrf(string $back = '/'): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { http_response_code(405); exit('Method not allowed.'); }
    if (!verifyCsrf()) redirect($back);
}
function currentUser(): ?array { return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null; }
function requireLogin(): void { if (!currentUser()) redirect('pages/login.php'); }
function requireRole(string $role): void { requireLogin(); if ((currentUser()['role'] ?? '') !== $role) { http_response_code(403); exit('You do not have permission to access this page.'); } }
function getConnection(): PDO { global $pdo; if (!$pdo instanceof PDO) throw new RuntimeException('Database connection is not initialized.'); return $pdo; }
function generateId(string $prefix): string {
    if (!in_array($prefix, ['usr','sub','tsk'], true)) throw new InvalidArgumentException('Invalid ID prefix.');
    $pdo = getConnection();
    $update = $pdo->prepare('UPDATE id_sequences SET next_id = LAST_INSERT_ID(next_id + 1) WHERE prefix = ?');
    $update->execute([$prefix]);
    if ($update->rowCount() === 0) {
        try { $pdo->prepare('INSERT INTO id_sequences(prefix,next_id) VALUES(?,0)')->execute([$prefix]); }
        catch (PDOException $e) { /* another request initialized this sequence */ }
        $update->execute([$prefix]);
    }
    $number = (int)$pdo->query('SELECT LAST_INSERT_ID()')->fetchColumn();
    if ($number < 1) throw new RuntimeException('Unable to generate a new record ID.');
    return $prefix . '_' . $number;
}
function toId($value): string { $value=trim((string)$value); return preg_match('/^(usr|sub|tsk)_[A-Za-z0-9_-]{1,24}$/', $value) ? $value : ''; }
function postParam(string $key, string $default = ''): string { return trim((string)($_POST[$key] ?? $default)); }
function logError(...$args): void {
    $dir=__DIR__.'/../logs'; if (!is_dir($dir)) @mkdir($dir,0775,true);
    $parts=[]; foreach ($args as $a) $parts[]=$a instanceof Throwable ? ($a->getMessage().' in '.$a->getFile().':'.$a->getLine()) : (string)$a;
    error_log(date('[Y-m-d H:i:s] ').implode(' | ',$parts).PHP_EOL,3,$dir.'/error.log');
}
function logActivity(string $userId, string $action, string $details = ''): void {
    $dir=__DIR__.'/../logs'; if (!is_dir($dir)) @mkdir($dir,0775,true);
    $line=date('Y-m-d H:i:s')." | ".$userId." | ".$action." | ".str_replace(["\r","\n"],' ',$details).PHP_EOL;
    error_log($line,3,$dir.'/activity.log');
}
function validDate(string $date): bool { $d=DateTime::createFromFormat('Y-m-d',$date); return $d && $d->format('Y-m-d')===$date; }
function textLength(string $value): int { return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : (preg_match_all('/./us', $value, $m) ?: strlen($value)); }
function validateText(string $value,string $label,int $min=1,int $max=255,bool $required=true): ?string { $n=textLength(trim($value)); if (!$required && $n===0) return null; if ($n<$min || $n>$max) return "$label must be between $min and $max characters."; return null; }
function validateEmailAddress(string $email): ?string { return filter_var($email,FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.'; }
function validatePassword(string $password, string $confirm = ''): ?string { if (strlen($password)<8) return 'Password must be at least 8 characters.'; if (!preg_match('/[A-Za-z]/',$password) || !preg_match('/[0-9]/',$password)) return 'Password must contain at least one letter and one number.'; if ($confirm!=='' && $password!==$confirm) return 'Passwords do not match.'; return null; }
function taskStatus(string $dueDate,string $status): string { if ($status==='Completed') return 'Completed'; return strtotime($dueDate)<strtotime(date('Y-m-d')) ? 'Overdue' : $status; }
function isOverdue(string $dueDate,string $status): bool { return taskStatus($dueDate,$status)==='Overdue'; }
function dueLabel(string $dueDate,string $status): string { return dueBadge($dueDate,$status)['label']; }
function dueBadge(string $dueDate,string $status): array {
    if ($status==='Completed') return ['class'=>'due-done','label'=>'Completed'];
    $today=strtotime(date('Y-m-d')); $due=strtotime($dueDate); if ($due===false) return ['class'=>'due-normal','label'=>'Scheduled'];
    $days=(int)round(($due-$today)/86400);
    if ($days<0) return ['class'=>'due-overdue','label'=>abs($days).' day'.(abs($days)===1?'':'s').' overdue'];
    if ($days===0) return ['class'=>'due-today','label'=>'Due today'];
    if ($days===1) return ['class'=>'due-soon','label'=>'Due tomorrow'];
    if ($days<=3) return ['class'=>'due-soon','label'=>'Due in '.$days.' days'];
    return ['class'=>'due-normal','label'=>'In '.$days.' days'];
}
function statusBadge(string $status): string { return '<span class="pill status-'.e(strtolower(str_replace(' ','-',$status))).'">'.e($status).'</span>'; }
function priorityBadge(string $priority): string { return '<span class="pill priority-'.e(strtolower($priority)).'">'.e($priority).'</span>'; }
function formatDate(?string $date): string { if (!$date) return '—'; $ts=strtotime($date); return $ts!==false?date('M j, Y',$ts):$date; }
function formatDateTime(?string $dateTime): string { if (!$dateTime) return '—'; $ts=strtotime($dateTime); return $ts!==false?date('M j, Y g:i A',$ts):$dateTime; }
function safeLocalPath(string $path,string $fallback='/pages/tasks/'): string { $path=trim($path); if ($path==='' || str_starts_with($path,'//') || preg_match('#^[a-z][a-z0-9+.-]*:#i',$path)) return $fallback; return str_starts_with($path,'/') ? $path : '/'.$path; }
function setThemeCookie(string $theme): void { if (!in_array($theme,['light','dark','system'],true)) $theme='system'; setcookie('stat_theme',$theme,['expires'=>time()+31536000,'path'=>'/','httponly'=>false,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]); }
function deleteAttachment(?string $filename): void { if (!$filename) return; $path=__DIR__.'/../uploads/'.basename($filename); if (is_file($path)) @unlink($path); }

function attachmentLabel(string $filename): string { return basename($filename); }
function tailLog(string $filename, int $lines=50): array { $path=__DIR__.'/../logs/'.basename($filename); if (!is_file($path)) return []; $data=@file($path, FILE_IGNORE_NEW_LINES); return $data ? array_slice($data, -$lines) : []; }
function readTaskFilters(): array { return ['q'=>trim($_GET['q']??''),'status'=>in_array($_GET['status']??'',STATUSES,true)?$_GET['status']:'','priority'=>in_array($_GET['priority']??'',PRIORITIES,true)?$_GET['priority']:'','user_id'=>toId($_GET['user_id']??''),'subject_id'=>toId($_GET['subject_id']??''),'sort'=>in_array($_GET['sort']??'due_asc',['due_asc','due_desc','priority','newest'],true)?$_GET['sort']:'due_asc']; }
function fetchTasks(PDO $pdo,array $filters,?string $ownerId=null): array { $sql="SELECT t.*, s.name AS subject_name, s.code AS subject_code, u.full_name AS student_name FROM tasks t LEFT JOIN subjects s ON s.id=t.subject_id LEFT JOIN users u ON u.id=t.user_id WHERE 1=1"; $p=[]; if ($ownerId!==null) {$sql.=' AND t.user_id=?';$p[]=$ownerId;} if ($filters['q']!=='') {$sql.=' AND (t.title LIKE ? OR t.description LIKE ? OR s.name LIKE ? OR u.full_name LIKE ?)';$v='%'.$filters['q'].'%';array_push($p,$v,$v,$v,$v);} if ($filters['status']!=='') {$sql.=' AND t.status=?';$p[]=$filters['status'];} if ($filters['priority']!=='') {$sql.=' AND t.priority=?';$p[]=$filters['priority'];} if (!empty($filters['user_id'])) {$sql.=' AND t.user_id=?';$p[]=$filters['user_id'];} if (!empty($filters['subject_id'])) {$sql.=' AND t.subject_id=?';$p[]=$filters['subject_id'];} $order=['due_asc'=>'t.due_date ASC','due_desc'=>'t.due_date DESC','priority'=>"FIELD(t.priority,'High','Medium','Low'), t.due_date ASC",'newest'=>'t.created_at DESC']; $sql.=' ORDER BY '.$order[$filters['sort']].', t.id DESC'; $st=$pdo->prepare($sql);$st->execute($p);return $st->fetchAll(); }
