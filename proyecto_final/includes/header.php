<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$is_logged_in = isset($_SESSION['email']);
$current_name = $_SESSION['name'] ?? 'Visitante';
?>
<header class="topbar">
  <div class="brand-left">
    <h2>Buzón Ciudadano</h2>
  </div>
  <div class="greeting">
    Hola, <strong><?= htmlspecialchars($current_name, ENT_QUOTES, 'UTF-8') ?></strong>

    <?php if ($is_logged_in): ?>
        <a class="logout" href="logout.php">Cerrar sesión</a>
    <?php else: ?>
        <a class="logout" href="index.php">Regresar al Login</a>
    <?php endif; ?>
  </div>
</header>
