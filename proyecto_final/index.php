<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


$tiempo_maximo = 600; 

if (isset($_SESSION['email'])) {

    // Cerrar por inactividad
    if (isset($_SESSION['ultima_actividad']) && (time() - $_SESSION['ultima_actividad']) > $tiempo_maximo) {
        session_unset();
        session_destroy();
        header('Location: index.php?timeout=1');
        exit;
    }

    $_SESSION['ultima_actividad'] = time();

    
    if (!empty($_SERVER['HTTP_REFERER']) && (
        strpos($_SERVER['HTTP_REFERER'], 'dashboard.php') !== false ||
        strpos($_SERVER['HTTP_REFERER'], 'edit_post.php') !== false
    )) {
        session_unset();
        session_destroy();
        header('Location: index.php?logout=1');
        exit;
    }
}


$message = $_SESSION['message'] ?? '';
$message_type = $_SESSION['message_type'] ?? 'error';
unset($_SESSION['message'], $_SESSION['message_type']);
?>
<?php if($message): ?>
    <div class="alert <?= $message_type ?>">
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; 


//  Manejo del modo Visitante
if (isset($_GET['guest'])) {
    $_SESSION['guest'] = true;
    header('Location: dashboard.php');
    exit;
}

// Manejo de mensajes: Recuperar y limpiar
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']); 

// Generación de Token CSRF para el formulario de login 
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); 
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>sesion - El Buzón</title>
<link rel="stylesheet" href="css/login.css">
<meta name="viewport" content="width=device-width,initial-scale=1">
</head>
<body>
<main class="centered">
    <div class="card auth-card">
        
        <a href="index.php?guest=1" class="btn guest-inline">
            Solo ver
        </a>

        <h1 class="brand">Iniciar sesion</h1>
        
        <?php if($message): ?>
            <div class="alert">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="login-buttons">
            <form action="actions/login.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                
                <input name="email" type="email" placeholder="Correo" required>
                <input name="password" type="password" placeholder="Contraseña" required>
                <button type="submit" class="btn">Entrar</button>
            </form>

            <div class="form-buttons">
                <p>¿aún no tienes una cuenta?<a href="pag_register.php" class="boot"> Registrarse</a></p>
            </div>
        </div>
    </div>
</main>
</body>
</html>
