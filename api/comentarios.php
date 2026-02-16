<?php
// api/comentarios.php
ob_start();
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once '../db.php'; 

$response = array();

// --- MODO LECTURA (GET) ---
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    
    if (isset($_GET['pagina_id'])) {
        $pagina_id = $_GET['pagina_id'];

        // [CAMBIO IMPORTANTE AQUÍ ABAJO]
        // He añadido "u.id as user_id" a la consulta.
        // Ahora Android sabrá quién es el autor para poder abrir su perfil.
        $sql = "SELECT c.id, c.comentario, c.fecha, u.username, u.avatar, u.id as user_id 
                FROM comentarios c 
                JOIN usuarios u ON c.user_id = u.id 
                WHERE c.pagina_id = :pid 
                ORDER BY c.fecha DESC";
        
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':pid' => $pagina_id]);
            $comentarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Enviamos la lista limpia
            echo json_encode($comentarios);
            exit(); 
            
        } catch (Exception $e) {
            $response['error'] = "Error SQL: " . $e->getMessage();
        }
    } else {
        $response['error'] = "Falta el pagina_id";
    }

} 
// --- MODO ESCRITURA (POST) ---
else if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Recibimos los datos
    $pagina_id = $_POST['pagina_id'];
    $user_id = $_POST['user_id'];
    $comentario = $_POST['comentario'];

    if (!empty($pagina_id) && !empty($user_id) && !empty($comentario)) {
        
        $sqlInsert = "INSERT INTO comentarios (pagina_id, user_id, comentario, fecha) VALUES (:pid, :uid, :txt, NOW())";
        
        try {
            $stmt = $pdo->prepare($sqlInsert);
            $stmt->execute([':pid' => $pagina_id, ':uid' => $user_id, ':txt' => $comentario]);
            
            $response['success'] = true;
            $response['message'] = "Comentario guardado";
        } catch (Exception $e) {
            $response['success'] = false;
            $response['message'] = "Error al guardar: " . $e->getMessage();
        }
    } else {
        $response['success'] = false;
        $response['message'] = "Faltan datos";
    }
}

ob_clean();
echo json_encode($response);
?>