<?php
// api/articulos.php
require '../db.php';
header('Content-Type: application/json; charset=utf-8');

$user_id = $_GET['user_id'] ?? 0;
$categoria_id = $_GET['categoria_id'] ?? 0;
$buscar = $_GET['buscar'] ?? '';

try {
    $sql = "SELECT p.*, 
            (SELECT COUNT(*) FROM likes WHERE pagina_id = p.id) as likes,
            (SELECT COUNT(*) FROM likes WHERE pagina_id = p.id AND user_id = :uid) as i_liked
            FROM paginas p 
            WHERE p.estado = 'publicado'";

    if ($categoria_id > 0) $sql .= " AND p.categoria_id = :catid";
    if (!empty($buscar)) $sql .= " AND p.titulo LIKE :busq";

    $sql .= " ORDER BY p.fecha_creacion DESC";

    $stmt = $pdo->prepare($sql);
    $params = [':uid' => $user_id];
    if ($categoria_id > 0) $params[':catid'] = $categoria_id;
    if (!empty($buscar)) $params[':busq'] = "%$buscar%";

    $stmt->execute($params);
    $articulos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // --- CORRECCIÓN DEFINITIVA AQUÍ ---
    foreach ($articulos as &$a) {
        if (!empty($a['imagen'])) {
            // Usamos tu ruta local exacta
            $a['imagen_url'] = "http://10.148.34.90/PracticasDAM/TAREA8/uploads/" . $a['imagen'];
        } else {
            $a['imagen_url'] = null; 
        }
    }

    echo json_encode($articulos);
} catch (Exception $e) {
    echo json_encode([]);
}