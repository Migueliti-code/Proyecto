<?php
session_start();

// Generar token CSRF
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = $_SESSION['message'] ?? '';
$message_type = $_SESSION['message_type'] ?? '';
unset($_SESSION['message'], $_SESSION['message_type']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Registro - El Buzón</title>
  <link rel="stylesheet" href="css/register.css">
</head>
<body>
  <div class="auth-card">
    <h3>Crear cuenta</h3>

    <?php if ($message): ?>
      <div class="alert <?= htmlspecialchars($message_type) ?>">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <form action="actions/register.php" method="post" class="form" id="registerForm">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
      <input type="text" name="name" placeholder="Nombre" required>
      <input type="text" name="last_name" placeholder="Apellido" required>
      <input type="email" name="email" placeholder="Correo electrónico" required>
      <input type="password" id="password" name="password" placeholder="Contraseña" required minlength="8">
      <input type="password" id="password_confirm" name="password_confirm" placeholder="Confirmar contraseña" required minlength="8">
      <div id="passwordFeedback" class="password-match"></div>
      <button type="submit" class="btn">Registrarse</button>
    </form>
    <p style="margin-top:15px;">¿Ya tienes cuenta? <a href="index.php" style="color:#667eea;text-decoration:none;">Inicia sesión</a></p>
  </div>

  <script>
    const pass = document.getElementById('password');
    const confirm = document.getElementById('password_confirm');
    const feedback = document.getElementById('passwordFeedback');
    const form = document.getElementById('registerForm');

    function checkPasswords() {
      if (!pass.value || !confirm.value) {
        feedback.textContent = '';
        feedback.className = 'password-match';
        return;
      }
      if (pass.value === confirm.value) {
        feedback.textContent = ' Las contraseñas coinciden.';
        feedback.className = 'password-match ok';
      } else {
        feedback.textContent = '❌ Las contraseñas no coinciden.';
        feedback.className = 'password-match error';
      }
    }

    pass.addEventListener('input', checkPasswords);
    confirm.addEventListener('input', checkPasswords);


  </script>
</body>
</html>
