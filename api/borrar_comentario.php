<?php
// api/borrar_comentario.php
header("Content-Type: application/json");
require_once '../db.php';
if (ob_get_length()) ob_clean();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_comentario = $_POST['id'] ?? '';
    $id_admin = $_POST['user_id'] ?? '';

    // Verificamos si es admin
    $stmtUser = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
    $stmtUser->execute([$id_admin]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if ($user && $user['rol'] === 'admin') {
        $stmt = $pdo->prepare("DELETE FROM comentarios WHERE id = ?");
        if ($stmt->execute([$id_comentario])) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
    }
}
?>