<?php
// api/crear_articulo.php
ob_start();
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once '../db.php'; 

$response = array();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    $user_id = $_POST['user_id'] ?? '';
    $titulo = $_POST['titulo'] ?? '';
    $contenido = $_POST['contenido'] ?? '';
    // --- NUEVOS CAMPOS ---
    $categoria_id = $_POST['categoria_id'] ?? 1; 
    $estado = $_POST['estado'] ?? 'publicado'; 

    $titulo = limpiarHTML($titulo);
    $contenido = limpiarHTML($contenido);

    if (!empty($user_id) && !empty($titulo) && !empty($contenido)) {
        
        $nombre_imagen = null;
        if (isset($_FILES['imagen'])) {
            $resultado_subida = subirImagen($_FILES['imagen'], 'noticia');
            if ($resultado_subida['ok']) {
                $nombre_imagen = $resultado_subida['nombre'];
            } else {
                echo json_encode(['success' => false, 'message' => $resultado_subida['error']]);
                exit();
            }
        }

        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $titulo))) . "-" . time(); 

        // --- SQL ACTUALIZADO ---
        $sql = "INSERT INTO paginas (user_id, titulo, contenido, imagen, slug, estado, categoria_id, fecha_creacion) 
                VALUES (:uid, :tit, :cont, :img, :slug, :est, :cat, NOW())";
        
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':uid' => $user_id,
                ':tit' => $titulo,
                ':cont' => $contenido,
                ':img' => $nombre_imagen,
                ':slug' => $slug,
                ':est' => $estado,      // Dinámico
                ':cat' => $categoria_id  // Dinámico
            ]);
            
            $response['success'] = true;
            $response['message'] = "Noticia guardada como $estado";
        } catch (Exception $e) {
            $response['success'] = false;
            $response['message'] = "Error SQL: " . $e->getMessage();
        }

    } else {
        $response['success'] = false;
        $response['message'] = "Faltan datos obligatorios";
    }
}
ob_clean();
echo json_encode($response);
?>