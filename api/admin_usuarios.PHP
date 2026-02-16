<?php
// api/admin_usuarios.php
header("Content-Type: application/json");
require_once '../db.php';

// Limpiar salidas previas
if (ob_get_length()) ob_clean();

$metodo = $_SERVER['REQUEST_METHOD'];

// CASO 1: LISTAR USUARIOS (GET)
if ($metodo == 'GET') {
    try {
        $stmt = $pdo->query("SELECT id, username, email, rol, avatar FROM usuarios ORDER BY username ASC");
        $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Añadir URL completa del avatar para que la App lo muestre
        foreach ($usuarios as &$u) {
            $u['avatar_url'] = $u['avatar'] ? "http://10.148.34.90/PracticasDAM/TAREA8/uploads/" . $u['avatar'] : null;
        }
        
        echo json_encode($usuarios);
    } catch (Exception $e) {
        echo json_encode([]);
    }
} 

// CASO 2: ACCIONES DE GESTIÓN (POST)
if ($metodo == 'POST') {
    $accion = $_POST['accion'] ?? ''; // 'cambiar_rol' o 'borrar'
    $id_target = $_POST['id_usuario'] ?? '';

    if (empty($id_target)) {
        echo json_encode(['success' => false, 'message' => 'Falta ID usuario']);
        exit;
    }

    try {
        if ($accion == 'cambiar_rol') {
            $nuevo_rol = $_POST['nuevo_rol'];
            $stmt = $pdo->prepare("UPDATE usuarios SET rol = ? WHERE id = ?");
            $stmt->execute([$nuevo_rol, $id_target]);
            echo json_encode(['success' => true, 'message' => 'Rol actualizado']);
        } 
        else if ($accion == 'borrar') {
            // Borramos al usuario (OJO: Esto también borraría sus noticias si tienes FK con cascada)
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
            $stmt->execute([$id_target]);
            echo json_encode(['success' => true, 'message' => 'Usuario eliminado']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}