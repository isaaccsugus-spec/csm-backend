<?php
require_once '../db.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    // ELIMINADO: ", biografia" de la consulta
    $stmt = $pdo->prepare("SELECT id, username, email, avatar FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {
        $base_url = "http://10.148.34.90/PracticasDAM/TAREA8/uploads/";
        
        if ($usuario['avatar']) {
            $usuario['avatar_url'] = $base_url . $usuario['avatar'];
        } else {
            $usuario['avatar_url'] = null;
        }
        echo json_encode($usuario);
    } else {
        echo json_encode(["error" => "Usuario no encontrado"]);
    }
} else {
    echo json_encode(["error" => "ID invalido"]);
}
?>