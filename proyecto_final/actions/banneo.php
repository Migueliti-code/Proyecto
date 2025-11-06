<?php
require_once __DIR__ . '/../config/db.php'; // <-- REVISAR RUTA
if(session_status()===PHP_SESSION_NONE) session_start();

if(!($_SESSION['is_admin'] ?? false)){
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'Acceso denegado']); exit;
}

$user_id = (int)($_POST['user_id']??0);
if($user_id<=0){
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'ID de usuario inválido']); exit;
}

$stmt = $pdo->prepare("SELECT id,email,is_admin,banned FROM users WHERE id=:id");
$stmt->execute([':id'=>$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$user){ http_response_code(404); echo json_encode(['ok'=>false,'error'=>'Usuario no encontrado']); exit;}
if($user['is_admin']){
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'No se puede banear a un admin']); exit;
}

$newBanned = $user['banned']?0:1;
$update = $pdo->prepare("UPDATE users SET banned=:banned WHERE id=:id LIMIT 1");
$update->execute([':banned'=>$newBanned,':id'=>$user_id]);

echo json_encode(['ok'=>true,'message'=>"Usuario {$user['email']} ".($newBanned?'baneado':'desbaneado')]);
exit;
