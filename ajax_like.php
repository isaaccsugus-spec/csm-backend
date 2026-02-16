<?php
require 'db.php';
// iniciamos la sesión para obtener los datos del usuario 
session_start();

// 1. Verificaciones básicas ver si el usuario está logueado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'msg' => 'No logueado']);
    exit;
}
//solo se permite el método POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 2. SEGURIDAD: VERIFICAR TOKEN
    //comparamos el token enviado con el token de la sesión
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['status' => 'error', 'msg' => 'Token de seguridad inválido']);
        exit;
    }
    // verificamos que se haya enviado el ID de la página
    if (isset($_POST['pagina_id'])) {
        $pagina_id = $_POST['pagina_id'];
        $user_id = $_SESSION['user_id'];

        // Comprobar si ya existe 
        $check = $pdo->prepare("SELECT id FROM likes WHERE user_id = :uid AND pagina_id = :pid");
        $check->execute([':uid' => $user_id, ':pid' => $pagina_id]);
        
        if ($check->rowCount() > 0) {
            // Quitar like
            $pdo->prepare("DELETE FROM likes WHERE user_id = :uid AND pagina_id = :pid")->execute([':uid' => $user_id, ':pid' => $pagina_id]);
            $accion = 'unliked';
        } else {
            // Poner like
            $pdo->prepare("INSERT INTO likes (user_id, pagina_id) VALUES (:uid, :pid)")->execute([':uid' => $user_id, ':pid' => $pagina_id]);
            $accion = 'liked';
        }

        // Contar total
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE pagina_id = ?");
        $stmt->execute([$pagina_id]);
        $total = $stmt->fetchColumn();
        // envia ña respuesta en formato JSON
        echo json_encode(['status' => 'ok', 'accion' => $accion, 'total' => $total]);
    }
}
?>