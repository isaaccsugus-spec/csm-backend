<?php
// api/actualizar_perfil.php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
require_once '../db.php';

// Limpiar salidas accidentales
if (ob_get_length()) ob_clean();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $uid = $_POST['user_id'] ?? '';
    $nuevo_user = $_POST['username'] ?? '';
    $nueva_pass = $_POST['password'] ?? '';

    if (empty($uid)) {
        echo json_encode(['success' => false, 'message' => 'ID de usuario no recibido']);
        exit;
    }

    $params = [':nom' => $nuevo_user, ':uid' => $uid];
    $sql_sets = "username = :nom";

    // Solo actualizamos la contraseña si el usuario escribió algo
    if (!empty($nueva_pass)) {
        $sql_sets .= ", password = :pass";
        $params[':pass'] = password_hash($nueva_pass, PASSWORD_DEFAULT);
    }

    $nombreFinalAvatar = null;
    if (isset($_FILES['avatar']) && $_FILES['avatar']['size'] > 0) {
        $res = subirImagen($_FILES['avatar'], 'avatar'); 
        if ($res['ok']) {
            $sql_sets .= ", avatar = :av";
            $params[':av'] = $res['nombre'];
            $nombreFinalAvatar = $res['nombre']; // Guardamos el nombre para devolverlo
        }
    }

    $sql = "UPDATE usuarios SET $sql_sets WHERE id = :uid";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        // Devolvemos success y el nombre del nuevo avatar
        echo json_encode([
            'success' => true, 
            'message' => 'Perfil actualizado',
            'avatar' => $nombreFinalAvatar
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}