<?php
require_once __DIR__ . '/../config/db.php'; // Conexión PDO
session_start();

// 🔒 Verificar token CSRF
if (!isset($_POST['csrf_token'], $_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $_SESSION['message'] = 'Error de seguridad. Por favor, intenta de nuevo.';
    $_SESSION['message_type'] = 'error';
    header('Location: ../pag_register.php');
    exit;
}

// 🧹 Sanitizar y validar entradas
$name = trim(filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS));
$last_name = trim(filter_input(INPUT_POST, 'last_name', FILTER_SANITIZE_SPECIAL_CHARS));
$email = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
$password = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';

// 🚫 Verificar campos vacíos
if (empty($name) || empty($last_name) || empty($email) || empty($password) || empty($password_confirm)) {
    $_SESSION['message'] = 'Por favor completa todos los campos.';
    $_SESSION['message_type'] = 'error';
    header('Location: ../pag_register.php');
    exit;
}

// 📧 Validar formato del correo
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['message'] = 'El correo electrónico no es válido.';
    $_SESSION['message_type'] = 'error';
    header('Location: ../pag_register.php');
    exit;
}

// 🔑 Validar contraseñas
if ($password !== $password_confirm) {
    $_SESSION['message'] = 'Las contraseñas no coinciden.';
    $_SESSION['message_type'] = 'error';
    header('Location: ../pag_register.php');
    exit;
}

// 🔐 Validar longitud mínima de contraseña
if (strlen($password) < 8) {
    $_SESSION['message'] = 'La contraseña debe tener al menos 8 caracteres.';
    $_SESSION['message_type'] = 'error';
    header('Location: ../pag_register.php');
    exit;
}

// 🧭 Verificar si el correo ya existe
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
$stmt->execute([':email' => $email]);
if ($stmt->fetch()) {
    $_SESSION['message'] = 'Este correo ya está registrado. Por favor inicia sesión.';
    $_SESSION['message_type'] = 'error';
    header('Location: ../index.php');
    exit;
}

// 🔒 Hashear la contraseña
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// 📝 Insertar usuario en la base de datos como usuario normal (is_admin = 0)
$stmt = $pdo->prepare("
    INSERT INTO users (name, last_name, email, password_hash, is_admin, created_at)
    VALUES (:name, :last_name, :email, :password_hash, 0, NOW())
");
$stmt->execute([
    ':name' => $name,
    ':last_name' => $last_name,
    ':email' => $email,
    ':password_hash' => $hashed_password
]);

// 🧹 Limpiar token y redirigir con éxito
unset($_SESSION['csrf_token']);
$_SESSION['message'] = 'Registro exitoso. Ahora puedes iniciar sesión.';
$_SESSION['message_type'] = 'success';
header('Location: ../index.php');
exit;
?>
