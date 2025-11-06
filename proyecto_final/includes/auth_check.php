<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (!isset($_SESSION['email']) && !isset($_SESSION['guest'])) {
    $_SESSION['message'] = "Debes iniciar sesión para acceder a esta página.";
    header('Location: index.php');
    exit;
}
?>