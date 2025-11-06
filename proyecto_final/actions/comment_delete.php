<?php
require_once __DIR__ . '/../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$comment_id = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
if($comment_id <=0) exit(http_response_code(400));

// Verificar si puede eliminar
$stmt = $pdo->prepare("SELECT user_id FROM comments WHERE id=:id");
$stmt->execute([':id'=>$comment_id]);
$comment = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$comment) exit(http_response_code(404));

$canDelete = false;
if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']) $canDelete=true;
if (isset($_SESSION['user_id']) && $_SESSION['user_id']==$comment['user_id']) $canDelete=true;

if(!$canDelete) exit(http_response_code(403));

$delStmt = $pdo->prepare("DELETE FROM comments WHERE id=:id");
$delStmt->execute([':id'=>$comment_id]);
http_response_code(204);
