<?php
// api/admin_comentarios.php
header("Content-Type: application/json");
require_once '../db.php';

if (ob_get_length()) ob_clean();

$user_id = $_GET['user_id'] ?? '';

// 1. SEGURIDAD: Verificar Admin
if (empty($user_id)) { echo json_encode([]); exit; }

$stmtUser = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
$stmtUser->execute([$user_id]);
$usuario = $stmtUser->fetch(PDO::FETCH_ASSOC);

if (!$usuario || $usuario['rol'] !== 'admin') {
    echo json_encode([]); 
    exit;
}

// 2. CONSULTA: Comentarios + Autor + Titulo Noticia
// Usamos LEFT JOIN por si el usuario o la noticia fueron borrados
$sql = "SELECT c.id, c.comentario, c.fecha, 
               COALESCE(u.username, 'Usuario Eliminado') as autor,
               COALESCE(p.titulo, 'Noticia Eliminada') as titulo_noticia
        FROM comentarios c
        LEFT JOIN usuarios u ON c.user_id = u.id
        LEFT JOIN paginas p ON c.pagina_id = p.id
        ORDER BY c.fecha DESC LIMIT 50"; // Limitamos a los ultimos 50

try {
    $stmt = $pdo->query($sql);
    $comentarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Convertir IDs a enteros
    foreach ($comentarios as &$c) {
        $c['id'] = (int)$c['id'];
    }
    
    echo json_encode($comentarios);
} catch (Exception $e) {
    echo json_encode([]);
}
?>