<?php
require_once __DIR__ . '/../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// 🔒 Verificar usuario logueado
if (!isset($_SESSION['email'], $_SESSION['user_id'])) { 
    http_response_code(401); 
    exit; 
}

$post_id = (int)($_POST['post_id'] ?? 0);
$content_raw = trim($_POST['content'] ?? '');
if ($post_id <=0 || $content_raw === '') { 
    http_response_code(400); 
    exit; 
}

$current_user_id = $_SESSION['user_id'];
$isAdmin = ($_SESSION['is_admin'] ?? false);

// 🛑 Función de censura
$badwords = include __DIR__ . '/../includes/badwords.php';
function censor_text_inline($text, $badwords){
    $pattern = array_map(function($w){ return '/\b' . preg_quote($w,'/') . '\b/iu'; }, $badwords);
    return preg_replace($pattern, '###', $text);
}
$content = censor_text_inline($content_raw, $badwords);

// 🔍 Verificar propiedad del post o admin
$stmt = $pdo->prepare("SELECT user_id FROM posts WHERE id=:id");
$stmt->execute([':id'=>$post_id]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$post) { 
    http_response_code(404); 
    exit; 
}
if ($post['user_id'] != $current_user_id && !$isAdmin) { 
    http_response_code(403); 
    exit; 
}

// ✏️ Actualizar contenido
$upd = $pdo->prepare("UPDATE posts SET content=:ct WHERE id=:id");
$upd->execute([':ct'=>$content, ':id'=>$post_id]);

http_response_code(204);
exit;
