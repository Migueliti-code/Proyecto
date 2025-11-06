<?php
require_once __DIR__ . '/../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// 🔒 Verificar usuario logueado
if (!isset($_SESSION['email'], $_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

$current_user_id = $_SESSION['user_id'];
$isAdmin = !empty($_SESSION['is_admin']); // seguro

// Validar post_id
$post_id = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT) ?: 0;
if ($post_id <= 0) { 
    http_response_code(400); 
    exit; 
}

// 🔍 Verificar propiedad del post o admin
$stmt = $pdo->prepare("SELECT user_id FROM posts WHERE id=:id");
$stmt->execute([':id' => $post_id]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$post) { 
    http_response_code(404); 
    exit; 
}
if ($post['user_id'] != $current_user_id && !$isAdmin) {
    http_response_code(403); 
    exit; 
}

// 🖼 Eliminar archivos de imágenes
$imgStmt = $pdo->prepare("SELECT image_path FROM post_images WHERE post_id=:pid");
$imgStmt->execute([':pid' => $post_id]);
$uploadDir = __DIR__ . '/../';
while ($r = $imgStmt->fetch(PDO::FETCH_ASSOC)) {
    $file = $uploadDir . basename($r['image_path']); // seguro
    if (is_file($file)) @unlink($file);
}

// 🗑 Eliminar post (comentarios e imágenes se borran por CASCADE)
$del = $pdo->prepare("DELETE FROM posts WHERE id=:id");
$del->execute([':id' => $post_id]);

http_response_code($del->rowCount() > 0 ? 204 : 500);
exit;
