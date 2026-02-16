<?php
// api/borrar_articulo.php
header("Content-Type: application/json");
require_once '../db.php';

// Limpiar salidas previas
if (ob_get_length()) ob_clean();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_noticia = $_POST['id'] ?? '';
    $id_usuario = $_POST['user_id'] ?? ''; // Este es el ID de quien INTENTA borrar (el Admin)

    if (empty($id_noticia) || empty($id_usuario)) {
        echo json_encode(['success' => false, 'message' => 'Faltan datos']);
        exit;
    }

    try {
        // 1. Averiguar qué rol tiene quien intenta borrar
        $stmtUser = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
        $stmtUser->execute([$id_usuario]);
        $usuario = $stmtUser->fetch(PDO::FETCH_ASSOC);
        
        $esAdmin = ($usuario && $usuario['rol'] === 'admin');

        // 2. Ejecutar el borrado según el rol
        if ($esAdmin) {
            // SI ES ADMIN: Borramos la noticia sea de quien sea
            $stmt = $pdo->prepare("DELETE FROM paginas WHERE id = ?");
            $stmt->execute([$id_noticia]);
        } else {
            // SI ES USUARIO NORMAL: Solo borramos si la noticia es SUYA
            $stmt = $pdo->prepare("DELETE FROM paginas WHERE id = ? AND user_id = ?");
            $stmt->execute([$id_noticia, $id_usuario]);
        }

        // 3. Comprobar si se borró algo
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Noticia eliminada']);
        } else {
            // Si rowCount es 0, es que no tenía permiso o la noticia no existía
            echo json_encode(['success' => false, 'message' => 'No tienes permiso o no existe']);
        }

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error SQL: ' . $e->getMessage()]);
    }
}
?>