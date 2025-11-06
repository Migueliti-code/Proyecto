<?php
$DB_HOST = 'localhost';
$DB_NAME = 'denuncias_db';
$DB_USER = 'root'; 
$DB_PASS = ''; 

$is_dev_mode = true; 

try {
    // Conexión a la base de datos
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // ===============================
    // Crear primer admin si no existe
    // ===============================
    $adminEmail = 'miguelvc279@gmail.com';
    $adminPass  = 'miguel@2023';
    $adminName  = 'Miguel Ángel';
    $adminLast  = 'Vásquez';

    try {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$adminEmail]);

        if ($check->rowCount() === 0) {
            $hash = password_hash($adminPass, PASSWORD_DEFAULT);
            $insert = $pdo->prepare("
                INSERT INTO users (name, last_name, email, password_hash, is_admin)
                VALUES (?, ?, ?, ?, 1)
            ");
            $insert->execute([$adminName, $adminLast, $adminEmail, $hash]);
        }
    } catch (Exception $e) {
        error_log("Error creando admin inicial: " . $e->getMessage());
    }

} catch (PDOException $e) {
    if ($is_dev_mode) {
        die("DB connection failed: " . $e->getMessage());
    } else {
        // SEGURIDAD: No mostrar error de DB en producción
        error_log("Fallo crítico de conexión a la DB: " . $e->getMessage());
        http_response_code(500);
        die("Error interno del servidor. Por favor, inténtalo más tarde.");
    }
}
?>
