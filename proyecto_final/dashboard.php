<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/config/db.php';

// Regenerar sesión una sola vez
if (!isset($_SESSION['regenerated'])) {
    session_regenerate_id(true);
    $_SESSION['regenerated'] = true;
}

// Verificar si el usuario está logueado
$is_logged_in = isset($_SESSION['email']);
$visitor = false;

// Configurar sesión de visitante si no hay usuario logueado
if (!$is_logged_in && !isset($_SESSION['guest'])) {
    $_SESSION['email'] = null;
    $_SESSION['name']  = "Visitante";
    $_SESSION['user_id'] = null;
    $_SESSION['guest'] = true;
    $visitor = true;
} elseif (isset($_SESSION['guest'])) {
    $visitor = true;
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Comprobar admin
if ($is_logged_in && ($_SESSION['is_admin'] ?? false)) {
    $_SESSION['role'] = 'admin';
}

// Datos de usuario seguros
$current_name = htmlspecialchars($_SESSION['name'] ?? 'Visitante', ENT_QUOTES, 'UTF-8');
$message = htmlspecialchars($_SESSION['message'] ?? '', ENT_QUOTES, 'UTF-8');
$message_type = htmlspecialchars($_SESSION['message_type'] ?? 'success', ENT_QUOTES, 'UTF-8');
unset($_SESSION['message'], $_SESSION['message_type']);
?>

<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Dashboard - Buzón Ciudadano</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/post.css">
  <link rel="stylesheet" href="css/message.css">
</head>
<body>

  <!-- ========================= -->
  <!-- ENCABEZADO / TOPBAR -->
  <!-- ========================= -->
  <div class="topbar">
    <div class="logo-center">
      <img id="siteLogo" src="logotipo.png" alt="Logo" class="site-logo-img"
           data-light="logotipo.png" data-dark="fondo_dark.png">
    </div>

    <div class="greeting">
      Bienvenido, <strong><?= $current_name ?></strong>
      <?php if($visitor): ?>
        <a href="index.php" class="btn ghost" style="margin-left:10px;">Regresar al login</a>
      <?php else: ?>
        <a class="logout" href="logout.php">Cerrar sesión</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- ========================= -->
  <!-- CONTENIDO PRINCIPAL -->
  <!-- ========================= -->
  <main class="container">
    <?php if ($message): ?>
      <div id="flashToast" class="toast <?= $message_type ?>"><?= $message ?></div>
    <?php endif; ?>

    <!-- ========================= -->
    <!-- BARRA DE BÚSQUEDA -->
    <!-- ========================= -->
    <div class="search-bar">
      <input id="authorSearch" placeholder="Buscar por autor">
    </div>

    <!-- ========================= -->
    <!-- CONTROLES / FILTROS -->
    <!-- ========================= -->
    <div class="controls">
      <div class="filters">
        <select id="categoryFilter">
          <option value="">Todos los temas</option>
          <?php foreach($pdo->query("SELECT id,name FROM categories ORDER BY name")->fetchAll() as $c){
            echo '<option value="'.(int)$c['id'].'">'.htmlspecialchars($c['name']).'</option>';
          } ?>
        </select>

        <select id="orderSelect">
          <option value="recent">Más recientes</option>
          <option value="likes">Más me gusta</option>
        </select>
      </div>

      <!-- Botones -->
      <div class="buttons">
        <button id="darkToggle" class="btn mode-toggle">Modo</button>
        <?php if (!$visitor): ?>
          <button id="openPostBtn" class="btn new-post">Nueva Publicación</button>
        <?php endif; ?>
      </div>
    </div>

    <!-- ========================= -->
    <!-- MODO VISITANTE -->
    <!-- ========================= -->
    <?php if ($visitor): ?>
      <h4 class="info">Estás en modo solo ver.</h4>
    <?php endif; ?>

    <!-- ========================= -->
    <!-- POSTS -->
    <!-- ========================= -->
    <div id="postsGrid" class="posts-grid"></div>
  </main>

  <!-- ========================= -->
  <!-- MODAL CREAR PUBLICACIÓN -->
  <!-- ========================= -->
  <?php if (!$visitor): ?>
  <div id="postModal" class="modal">
    <div class="modal-content">
      <span class="close-btn" onclick="closeModal('postModal')">&times;</span>
      <h2>Crear Publicación</h2>
      <form id="createPostForm" action="actions/create_post.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

        <div class="create-grid">
          <div>
            
            <textarea class="contenido" name="content"  placeholder="Escribe tu publicación..." required></textarea>

           <label for="postImagesInput" class="custom-file-label">
             📁 Seleccionar imágenes
           </label>
            <input type="file" name="images[]" id="postImagesInput" accept="image/*" multiple>
            
            <div id="imagePreview" class="image-preview"></div>

            <label>
              <select name="category_id" required>
                <option value="">Categoría</option>
                <?php
                $cats = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
                foreach($cats as $c) {
                  echo '<option value="'.(int)$c['id'].'">'.htmlspecialchars($c['name']).'</option>';
                }
                ?>
              </select>
            </label>

                <label for="expires_at">Fecha de expiración:
                <input type="datetime-local" name="expires_at" id="expires_at">
                </label>

            <div style="margin-top:10px;">
              <button type="submit" class="btn">Publicar</button>
              <button type="button" class="btn ghost" onclick="closeModal('postModal')">Cancelar</button>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- ========================= -->
  <!-- MODAL EDITAR PUBLICACIÓN -->
  <!-- ========================= -->
  <div id="editPostModal" class="modal">
    <div class="modal-content">
      <span class="close-btn" onclick="closeModal('editPostModal')">&times;</span>
      <h3>Editar Publicación</h3>
      <input type="hidden" id="editPostId">
      <textarea  class="contedit" id="editPostContent" rows="6"></textarea>

      <div class="modal-actions">
        <button id="saveEditBtn" class="btn">Guardar</button>
        <button class="btn ghost" onclick="closeModal('editPostModal')">Cancelar</button>
      </div>
    </div>
  </div>

  <!-- ========================= -->
  <!-- MODAL ELIMINAR PUBLICACIÓN -->
  <!-- ========================= -->

              

  <div id="deletePostModal" class="delete-modal">
    <div class="modal-content">
      <h3>Confirmar eliminación</h3>
      <p>¿Seguro que deseas eliminar esta publicación?</p>
      <div class="modal-actions">
        <button id="confirmDeleteBtn" class="btn">Eliminar</button>
        <button class="btn ghost" onclick="closeModal('deletePostModal')">Cancelar</button>
      </div>
    </div>
  </div>

  <!-- ========================= -->
  <!-- SCRIPTS -->
  <!-- ========================= -->
  <script>
    const CURRENT_USER_EMAIL = <?= json_encode($_SESSION['email'] ?? '') ?>;
  </script>
  <script src="js/main.js"></script>


</body>
</html>

