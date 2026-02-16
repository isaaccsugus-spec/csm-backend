<?php
// api/admin_articulos.php
header("Content-Type: application/json");
require_once '../db.php';

if (ob_get_length()) ob_clean();

// 1. RECIBIMOS EL ID DEL USUARIO QUE PIDE LA LISTA
$user_id = $_GET['user_id'] ?? '';

if (empty($user_id)) {
    echo json_encode([]); // Si no hay ID, lista vacía
    exit;
}

try {
    // 2. VERIFICAMOS SI ESE USUARIO ES ADMIN
    $stmtUser = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
    $stmtUser->execute([$user_id]);
    $usuario = $stmtUser->fetch(PDO::FETCH_ASSOC);

    // Si no existe o no es admin, cortamos aquí
    if (!$usuario || $usuario['rol'] !== 'admin') {
        echo json_encode([]); 
        exit;
    }

    // 3. SI PASA EL CONTROL, DEVOLVEMOS LAS NOTICIAS (Con LEFT JOIN)
    $sql = "SELECT p.*, COALESCE(u.username, 'Usuario Eliminado') as autor 
            FROM paginas p 
            LEFT JOIN usuarios u ON p.user_id = u.id 
            ORDER BY p.fecha_creacion DESC";
    
    $stmt = $pdo->query($sql);
    $articulos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($articulos as &$a) {
        $a['imagen_url'] = $a['imagen'] ? "http://10.148.34.90/PracticasDAM/TAREA8/uploads/" . $a['imagen'] : null;
        $a['id'] = (int)$a['id'];
    }

    echo json_encode($articulos);

} catch (Exception $e) {
    echo json_encode([]);
}
?>