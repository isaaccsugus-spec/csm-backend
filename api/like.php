<?php
// api/like.php
ob_start();
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once '../db.php'; 

$response = array();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    if (!isset($pdo)) {
        $response['success'] = false;
        $response['message'] = "Error conexión BD";
    } else {
        // Recibimos los datos
        $user_id = $_POST['user_id']; 
        $pagina_id = $_POST['pagina_id'];

        // --- CORRECCIÓN AQUÍ: Usamos 'user_id' en lugar de 'usuario_id' ---
        
        // 1. Comprobamos si ya existe el like
        $sqlCheck = "SELECT * FROM likes WHERE user_id = :uid AND pagina_id = :pid";
        $stmt = $pdo->prepare($sqlCheck);
        $stmt->execute([':uid' => $user_id, ':pid' => $pagina_id]);
        
        if ($stmt->rowCount() > 0) {
            // --- BORRAR (DISLIKE) ---
            // Fíjate que ahora dice user_id
            $sqlDelete = "DELETE FROM likes WHERE user_id = :uid AND pagina_id = :pid";
            $stmtDel = $pdo->prepare($sqlDelete);
            $stmtDel->execute([':uid' => $user_id, ':pid' => $pagina_id]);
            $action = "unliked";
        } else {
            // --- CREAR (LIKE) ---
            // Fíjate que ahora dice user_id
            $sqlInsert = "INSERT INTO likes (user_id, pagina_id, fecha) VALUES (:uid, :pid, NOW())";
            $stmtIns = $pdo->prepare($sqlInsert);
            $stmtIns->execute([':uid' => $user_id, ':pid' => $pagina_id]);
            $action = "liked";
        }

        // 2. Contamos el total
        $sqlCount = "SELECT COUNT(*) as total FROM likes WHERE pagina_id = :pid";
        $stmtCount = $pdo->prepare($sqlCount);
        $stmtCount->execute([':pid' => $pagina_id]);
        $total = $stmtCount->fetch()->total;

        $response['success'] = true;
        $response['action'] = $action;
        $response['new_likes'] = $total;
    }
} else {
    $response['success'] = false;
    $response['message'] = "Método no permitido";
}

ob_clean();
echo json_encode($response);
?>