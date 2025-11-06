<?php
require_once __DIR__ . '/../config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json');

// Verificar login
if (empty($_SESSION['user_id'])) {
    echo json_encode(['ok' => false, 'message' => 'Debes iniciar sesión']);
    exit;
}

$post_id = isset($_POST['post_id']) ? (int)$_POST['post_id'] : 0;
$content = trim($_POST['content'] ?? '');

if ($post_id <= 0 || $content === '') {
    echo json_encode(['ok' => false, 'message' => 'Datos incompletos']);
    exit;
}

try {
    // 🔹 Cargar lista de palabras prohibidas
    $bad_words = include __DIR__ . '/../includes/badwords.php'; // debe devolver un array de palabras

    if (!empty($bad_words)) {
        // Crear expresión regular (palabras exactas, sin distinguir mayúsculas)
        $pattern = '/\b(' . implode('|', array_map('preg_quote', $bad_words)) . ')\b/i';
        
        // Reemplazo: convierte cada palabra en asteriscos del mismo tamaño
        $content = preg_replace_callback($pattern, function ($matches) {
            $len = mb_strlen($matches[0], 'UTF-8');
            return str_repeat('*', $len);
        }, $content);
    }
    // 🔹 Insertar comentario censurado
    $stmt = $pdo->prepare("
        INSERT INTO comments (post_id, user_id, content, created_at)
        VALUES (:pid, :uid, :content, NOW())
    ");
    $stmt->execute([
        ':pid' => $post_id,
        ':uid' => $_SESSION['user_id'],
        ':content' => $content
    ]);

    // 🔹 Obtener cantidad actualizada de comentarios
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM comments WHERE post_id = :pid");
    $countStmt->execute([':pid' => $post_id]);
    $count = (int)$countStmt->fetchColumn();

    echo json_encode(['ok' => true, 'count' => $count]);
} catch (PDOException $e) {
    error_log("Error insertando comentario: " . $e->getMessage());
    echo json_encode(['ok' => false, 'message' => 'Error interno']);
}
