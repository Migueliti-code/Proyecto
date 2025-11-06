<?php
require_once __DIR__ . '/../config/db.php';
session_start();

// 🚫 Solo usuarios logueados
if (!isset($_SESSION['email']) || isset($_SESSION['guest'])) {
    $_SESSION['message'] = 'Debes iniciar sesión para crear un post.';
    $_SESSION['message_type'] = 'error';
    header('Location: ../index.php');
    exit;
}

// 🔒 CSRF
if (!isset($_POST['csrf_token'], $_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['message'] = 'Error de seguridad. Por favor intenta de nuevo.';
    $_SESSION['message_type'] = 'error';
    header('Location: ../dashboard.php');
    exit;
}

// 📝 Recibir y sanitizar datos
$user_id = $_SESSION['user_id'];
$content = trim($_POST['content'] ?? '');
$category_id = intval($_POST['category_id'] ?? 0);
$expires_at_input = trim($_POST['expires_at'] ?? '');

// ⚠ Validaciones
if (!$content || !$category_id) {
    $_SESSION['message'] = 'Debes completar el contenido y seleccionar categoría.';
    $_SESSION['message_type'] = 'error';
    header('Location: ../dashboard.php');
    exit;
}

// 🚫 Filtrar malas palabras
$bad_words =include __DIR__ . '/../includes/badwords.php'; // <- reemplaza con tu lista real
if ($bad_words) {
    $pattern = '/\b(' . implode('|', $bad_words) . ')\b/i';
    $content = preg_replace($pattern, '###', $content);
}

// 📅 Procesar fecha de vencimiento
$expires_at = null;
if ($expires_at_input) {
    $timestamp = strtotime($expires_at_input);
    if ($timestamp !== false) {
        $expires_at = date('Y-m-d H:i:s', $timestamp);
    }
}

// 💾 Insertar post
$stmt = $pdo->prepare("
    INSERT INTO posts (user_id, category_id, content, expires_at)
    VALUES (:user_id, :category_id, :content, :expires_at)
");
$stmt->execute([
    ':user_id' => $user_id,
    ':category_id' => $category_id,
    ':content' => $content,
    ':expires_at' => $expires_at
]);
$post_id = $pdo->lastInsertId();

// 🖼 Manejar imágenes
if (!empty($_FILES['images']['name'][0])) {
    $uploadDir = __DIR__ . '/../uploads/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $count = 0;
    foreach ($_FILES['images']['tmp_name'] as $index => $tmpName) {
        if ($count >= 8) break; // máximo 8 imágenes

        $name = basename($_FILES['images']['name'][$index]);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (!in_array($ext, $allowed)) continue;

        $newName = uniqid('img_', true) . '.' . $ext;
        $destination = $uploadDir . $newName;

        if (move_uploaded_file($tmpName, $destination)) {
            $stmt = $pdo->prepare("
                INSERT INTO post_images (post_id, image_path)
                VALUES (:post_id, :image_path)
            ");
            $stmt->execute([
                ':post_id' => $post_id,
                ':image_path' => 'uploads/' . $newName
            ]);
            $count++;
        }
    }
}

// 🔑 Limpiar token CSRF
unset($_SESSION['csrf_token']);

$_SESSION['message'] = 'Post creado exitosamente.';
$_SESSION['message_type'] = 'success';
header('Location: ../dashboard.php');
exit;
