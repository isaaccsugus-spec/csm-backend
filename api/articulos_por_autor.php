<?php
require_once '../db.php';

$autor_id = isset($_GET['autor_id']) ? intval($_GET['autor_id']) : 0;
$user_id_viewer = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0; 

// CORRECCIÓN: Cambiado 'articulo_id' por 'pagina_id'
$sql = "SELECT p.*, u.username as autor, u.avatar as autor_avatar,
        (SELECT COUNT(*) FROM likes WHERE pagina_id = p.id) as likes,
        (SELECT COUNT(*) FROM likes WHERE pagina_id = p.id AND user_id = ?) as i_liked
        FROM paginas p 
        LEFT JOIN usuarios u ON p.user_id = u.id 
        WHERE p.user_id = ?
        ORDER BY p.fecha_creacion DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id_viewer, $autor_id]);
    $articulos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Procesar imágenes
    foreach ($articulos as &$art) {
        if ($art['imagen']) {
            // Asegúrate de que esta IP es la correcta
            $art['imagen_url'] = "http://10.148.34.90/PracticasDAM/TAREA8/uploads/" . $art['imagen'];
        } else {
            $art['imagen_url'] = null;
        }
    }

    echo json_encode($articulos);

} catch (Exception $e) {
    // Si hay error SQL, devolvemos array vacío o el error para depurar
    echo json_encode([]); 
}
?>