<?php
require_once __DIR__.'/../../includes/auth.php'; requireRole('admin');
$id=toId($_GET['id'] ?? '');if(!$id){http_response_code(404);exit('File not found.');}
$st=$pdo->prepare('SELECT attachment FROM tasks WHERE id=?');$st->execute([$id]);$file=$st->fetchColumn();
if(!$file){http_response_code(404);exit('File not found.');}
$path=__DIR__.'/../../uploads/'.basename($file);if(!is_file($path)){http_response_code(404);exit('File not found.');}
header('X-Content-Type-Options: nosniff');header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="'.basename($file).'"');header('Content-Length: '.filesize($path));readfile($path);exit;
