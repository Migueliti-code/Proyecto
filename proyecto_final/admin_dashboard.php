<?php
require_once 'config/db.php'; // <-- REVISAR RUTA
session_start();

// Solo admins
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    die("Acceso denegado.");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Panel Admin</title>
<link rel="stylesheet" href="css/admin.css"> <!-- <-- REVISAR RUTA -->
</head>
<body>
<div class="admin-container">

  <h1>Panel de Administración</h1>

  <!-- Pestañas -->
  <div class="tabs">
    <button class="tab-btn active" data-tab="users-tab">Usuarios</button>
    <button class="tab-btn" data-tab="posts-tab">Posts</button>
  </div>

  <!-- Contenido Usuarios -->
  <div id="users-tab" class="tab-content active">
    <h2>Usuarios</h2>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>Email</th>
          <th>Admin</th>
          <th>Baneado</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $stmt = $pdo->query("SELECT id, name, last_name, email, is_admin, banned FROM users");
        while($row = $stmt->fetch(PDO::FETCH_ASSOC)):
        ?>
        <tr data-userid="<?= $row['id'] ?>">
          <td><?= $row['id'] ?></td>
          <td><?= htmlspecialchars($row['name'].' '.$row['last_name']) ?></td>
          <td><?= htmlspecialchars($row['email']) ?></td>
          <td><?= $row['is_admin'] ? 'Sí' : 'No' ?></td>
          <td><?= $row['banned'] ? 'Sí' : 'No' ?></td>
          <td>
            <?php if(!$row['is_admin']): ?>
              <button class="make-admin-btn">Hacer Admin</button>
            <?php else: ?>
              <button class="remove-admin-btn">Quitar Admin</button>
            <?php endif; ?>
            <button class="ban-btn"><?= $row['banned'] ? 'Desbanear' : 'Banear' ?></button>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <!-- Contenido Posts -->
  <div id="posts-tab" class="tab-content">
    <h2>Posts</h2>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Autor</th>
          <th>Contenido</th>
          <th>Fecha</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody id="posts-body">
        <?php
        $stmt = $pdo->query("SELECT posts.id, users.name, users.last_name, posts.content, posts.created_at 
                             FROM posts JOIN users ON posts.user_id = users.id");
        while($row = $stmt->fetch(PDO::FETCH_ASSOC)):
        ?>
        <tr data-postid="<?= $row['id'] ?>">
          <td><?= $row['id'] ?></td>
          <td><?= htmlspecialchars($row['name'].' '.$row['last_name']) ?></td>
          <td><?= htmlspecialchars(substr($row['content'],0,50)).'...' ?></td>
          <td><?= htmlspecialchars($row['created_at']) ?></td>
          <td><button class="delete-post-btn">Eliminar</button></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

</div>

<script src="js/admin.js"></script> <!-- <-- REVISAR RUTA -->
</body>
</html>
