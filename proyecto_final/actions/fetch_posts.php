<?php
// Incluye la conexión a la base de datos desde el archivo db.php
require_once __DIR__ . '/../config/db.php';

// Inicia la sesión si aún no está iniciada
if (session_status() === PHP_SESSION_NONE) session_start();

// Establece la zona horaria de Guatemala
date_default_timezone_set('America/Guatemala');

// Obtiene el correo del usuario actual desde la sesión
$current_email = $_SESSION['email'] ?? null;

// Determina si el visitante no ha iniciado sesión
$isVisitor = empty($current_email);

// Colores personalizados según la categoría del post
$category_colors = [
    'Evento' => '#e9e577ff',
    'Comunidad' => '#00CED1',
    'Problema' => '#FFA500',
    'Importante' => '#00008B',
    'Aviso' => '#FF0000',
    'Queja' => '#800080'
];

// Tipos de orden permitidos para mostrar los posts
$valid_orders = [
    'recent' => 'p.created_at DESC',             // Ordena por más recientes
    'likes' => 'p.likes_count DESC, p.created_at DESC' // Ordena por más likes
];

// Obtiene el orden actual desde la URL (?order=)
$order = $_GET['order'] ?? 'recent';

// Aplica el orden válido o el predeterminado
$order_sql = $valid_orders[$order] ?? $valid_orders['recent'];

// Filtro por autor (nombre o correo)
$author_q = trim($_GET['author'] ?? '');

// Filtro por categoría (si existe)
$category_filter = isset($_GET['category']) && $_GET['category'] !== '' ? (int)$_GET['category'] : null;

// Consulta SQL base para obtener posts con información del autor y categoría
$sql = "SELECT p.*, u.name, u.last_name, u.is_admin, u.email, c.name as category_name
        FROM posts p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE 1=1 ";
$params = [];

// Si hay filtro de categoría, se agrega al WHERE
if ($category_filter) {
    $sql .= " AND p.category_id = :cat ";
    $params[':cat'] = $category_filter;
}

// Si hay búsqueda por autor, se filtra por nombre, apellido o correo
if ($author_q !== '') {
    $sql .= " AND (u.name LIKE :author OR u.last_name LIKE :author OR u.email LIKE :author) ";
    $params[':author'] = "%{$author_q}%";
}

// Orden final y límite de resultados
$sql .= " ORDER BY $order_sql LIMIT 200";

// Prepara y ejecuta la consulta
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

// Guarda todos los posts en un arreglo asociativo
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Función de ayuda para escapar texto HTML y evitar inyecciones
function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

// Recorre cada post obtenido
foreach ($posts as $p) {

    // Verifica si el post tiene fecha de expiración
    if (!empty($p['expires_at'])) {
        $expires_ts = strtotime($p['expires_at']);
        // Si solo hay fecha sin hora, asume el fin del día
        if (strlen($p['expires_at']) === 10) $expires_ts = strtotime($p['expires_at'].' 23:59:59');
        // Si ya expiró, se omite
        if ($expires_ts <= time()) continue;
    }

    // Variables del post
    $post_id = (int)$p['id'];
    $author_name = e($p['name'] ?? 'Anonimo');
    $author_last = e($p['last_name'] ?? '');
    $full_name = trim($author_name . ' ' . $author_last);
    $created = date("d/m/Y H:i", strtotime($p['created_at']));
    $likes = (int)$p['likes_count'];
    $isOwner = (!$isVisitor && $current_email === ($p['email'] ?? '')); // Dueño del post
    $isAdmin = (int)$p['is_admin'] === 1; // Verifica si es admin
    $nameClass = $isAdmin ? 'admin-name' : '';

    // Obtiene las imágenes asociadas al post
    $imgStmt = $pdo->prepare("SELECT * FROM post_images WHERE post_id=:pid ORDER BY uploaded_at ASC");
    $imgStmt->execute([':pid' => $post_id]);
    $imgs = $imgStmt->fetchAll(PDO::FETCH_ASSOC);
    $img_paths = array_map(fn($it)=>$it['image_path'],$imgs);

    // Obtiene los comentarios del post con el nombre del usuario
    $cStmt = $pdo->prepare("SELECT c.*, u.name, u.last_name FROM comments c LEFT JOIN users u ON c.user_id = u.id WHERE c.post_id = :pid ORDER BY c.created_at DESC");
    $cStmt->execute([':pid'=>$post_id]);
    $comments = $cStmt->fetchAll(PDO::FETCH_ASSOC);
    $comments_count = count($comments);

    // Color del nombre de la categoría
    $cat_color = $category_colors[$p['category_name']] ?? 'gray';

    // Inicio del contenedor HTML del post
    echo "<div class='post-card' data-id='{$post_id}' data-images='" . e(json_encode($img_paths)) . "'>";
    
    // Muestra el nombre de la categoría con color
    if (!empty($p['category_name'])) {
        echo "<span class='post-category' style='background: {$cat_color};'>" . e($p['category_name']) . "</span>";
    }

    // Encabezado del post (autor y botones si aplica)
    echo "<div class='post-header'>";
    echo "<div class='post-author'><strong class='{$nameClass}'>" . e($full_name) . "</strong></div>";
    if ($isOwner || $isAdmin) {
        echo '<div class="post-actions">';
        echo '<button class="edit-btn small" data-id="'.$post_id.'">Editar</button>';
        echo '<button class="delete-btn ghost small" data-id="'.$post_id.'">Eliminar</button>';
        echo '</div>';
    }
    echo "</div>";

    // Si el post expira, muestra cuánto tiempo queda
    if (!empty($p['expires_at'])) {
        $remaining = strtotime($p['expires_at']) - time();
        if ($remaining > 0) {
            $hours = floor($remaining/3600);
            $minutes = floor(($remaining%3600)/60);
            echo "<div class='post-timer'>Expira en: {$hours}h {$minutes}m</div>";
        }
    }

    // Cuerpo del post (contenido principal)
    echo "<div class='post-body'>" . nl2br(e($p['content'])) . "</div>";

    // Muestra las imágenes si existen
    if ($img_paths) {
        echo "<div class='post-images'>";
        $show = min(4, count($img_paths)); // Solo muestra las primeras 4
        for ($i=0;$i<$show;$i++){
            $f = e($img_paths[$i]);
            echo "<img class='thumb' src='/" . $f . "' data-full='/" . $f . "' alt='img'>";
        }
        // Si hay más de 4, muestra un indicador "+n"
        if (count($img_paths) > 4) {
            echo "<div class='more-overlay' role='button' title='Ver galería'>+".(count($img_paths)-4)."</div>";
        }
        echo "</div>";
    }

    // Pie del post: fecha y likes
   // Pie del post: fecha, likes y contador de comentarios
echo "<div class='post-footer'>";
echo "<span class='post-date'>{$created}</span>";

// Contenedor de likes y comentarios
echo "<div style='display:flex;gap:15px;align-items:center;'>";

// Botón de like
$likeClass = $isOwner ? 'liked' : '';
echo "<button class='like-btn {$likeClass}' data-id='{$post_id}'>❤</button>";
echo "<span class='likes-count' data-id='{$post_id}'>{$likes}</span>";

// Contador de comentarios 🗨️
echo "<div class='comment-counter' title='Número de comentarios'>";
echo "💬 {$comments_count}";
echo "</div>";

echo "</div></div>";


    // Sección de comentarios
    echo "<div class='comments-panel' data-post='{$post_id}'>";
    echo "<div class='comments-list' id='comments-{$post_id}'>";

    // Si no hay comentarios, muestra mensaje
    if ($comments_count === 0) {
        echo "<div class='no-comments'>Aún no hay comentarios</div>";
    } else {
        // Recorre los comentarios
        foreach ($comments as $cm) {
            $author = e(($cm['name'] ?? 'Visitante') . ' ' . ($cm['last_name'] ?? ''));
            $ccontent = nl2br(e($cm['content']));
            $ctime = date("d/m/Y H:i", strtotime($cm['created_at']));
            $delBtn = '';
            $canDel = false;

            // Solo el autor o el admin pueden eliminar el comentario
            if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $cm['user_id']) $canDel = true;
            if (($_SESSION['is_admin'] ?? false)) $canDel = true;
            if ($canDel) $delBtn = "<button class='comment-delete btn ghost' data-id='".(int)$cm['id']."' title='Eliminar'>X</button>";

            // Muestra cada comentario
            echo "<div class='comment-item' data-id='".(int)$cm['id']."'>";
            if ($delBtn) echo "<div class='comment-controls'>{$delBtn}</div>";
            echo "<div class='comment-author'>{$author} <span class='comment-date'>{$ctime}</span></div>";
            echo "<div class='comment-content'>{$ccontent}</div>";
            echo "</div>";
        }
    }
    echo "</div>";

    // Formulario para comentar (solo si el usuario inició sesión)
    if (!empty($_SESSION['user_id'])) {
        echo "<div class='comment-form-inline'>";
        echo "<button class='send-comment btn small'>🡺</button>";
        echo "<textarea class='new-comment' rows='2' placeholder='Escribe un comentario...'></textarea>";
        echo "</div>";
    } else {
        // Si no ha iniciado sesión, muestra nota
        echo "<div class='comment-login-note'><small><a class=note href='index.php'>Inicia sesión </a>para comentar.</small></div>";
    }

    // Cierre de contenedores del post
    echo "</div>";
    echo "</div>";
}
?>
