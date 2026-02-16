<?php
// api/mis_articulos.php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
require_once '../db.php';

if (isset($_GET['user_id'])) {
    $user_id = $_GET['user_id'];
    
    // Consulta filtrada por usuario
    $sql = "SELECT * FROM paginas WHERE user_id = :uid ORDER BY fecha_creacion DESC";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':uid' => $user_id]);
        $articulos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Completamos URL de imagenes
        foreach ($articulos as &$articulo) {
             if ($articulo['imagen']) {
                $articulo['imagen_url'] = "http://10.148.34.90/PracticasDAM/TAREA8/uploads/" . $articulo['imagen'];
             } else {
                $articulo['imagen_url'] = null;
             }
        }
        
        echo json_encode($articulos);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    echo json_encode([]);
}
?>