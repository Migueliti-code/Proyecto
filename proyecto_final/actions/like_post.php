<?php
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

// Usuario logueado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Debes iniciar sesión para dar like.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$post_id = (int)($_POST['post_id'] ?? 0);
if ($post_id <= 0) {
    http_response_code(400); 
    echo json_encode(['ok' => false, 'message' => 'ID de publicación no válido.']);
    exit;
}

try {
    // Verificar si ya dio like
    $stmt = $pdo->prepare("SELECT id FROM reactions WHERE post_id=:pid AND user_id=:uid");
    $stmt->execute([':pid'=>$post_id, ':uid'=>$user_id]);
    $liked = $stmt->fetch() !== false;

    if (!$liked) {
        // Dar like
        $pdo->prepare("INSERT INTO reactions (post_id, user_id) VALUES (:pid, :uid)")
            ->execute([':pid'=>$post_id, ':uid'=>$user_id]);
        $pdo->prepare("UPDATE posts SET likes_count = likes_count + 1 WHERE id=:pid")
            ->execute([':pid'=>$post_id]);
    } else {
        // Quitar like
        $pdo->prepare("DELETE FROM reactions WHERE post_id=:pid AND user_id=:uid")
            ->execute([':pid'=>$post_id, ':uid'=>$user_id]);
        $pdo->prepare("UPDATE posts SET likes_count = likes_count - 1 WHERE id=:pid")
            ->execute([':pid'=>$post_id]);
    }

    // Contador actualizado
    $stmt_count = $pdo->prepare("SELECT likes_count FROM posts WHERE id=:pid");
    $stmt_count->execute([':pid' => $post_id]);
    $new_like_count = (int)$stmt_count->fetchColumn();

    echo json_encode([
        'ok' => true,
        'likes' => $new_like_count,
        'liked' => !$liked
    ]);

} catch (PDOException $e) {
    error_log("Error en like/unlike: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Error interno del servidor.']);
}
    if ($new_like_count < 0) $new_like_count = 0;

exit;
