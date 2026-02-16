<?php
require_once '../db.php';

// Recibir parámetros
$action = $_GET['action'] ?? '';
$mi_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0; // En Android enviaremos nuestro ID

if ($mi_id <= 0) {
    echo json_encode(["error" => "Usuario no identificado"]);
    exit;
}

$response = array();

// 1. OBTENER LISTA DE CONTACTOS (Para la pantalla principal del chat)
if ($action == 'get_contactos') {
    // La misma lógica SQL compleja de tu buzon.php pero devolviendo JSON
    $sql = "SELECT DISTINCT u.id, u.username, u.avatar,
            (SELECT COUNT(*) FROM mensajes m_count 
             WHERE m_count.remitente_id = u.id 
             AND m_count.destinatario_id = :yo_count 
             AND m_count.leido = 0) as sin_leer
            FROM usuarios u
            JOIN mensajes m ON (u.id = m.remitente_id OR u.id = m.destinatario_id)
            WHERE (m.remitente_id = :yo1 OR m.destinatario_id = :yo2) AND u.id != :yo3";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':yo_count' => $mi_id, ':yo1' => $mi_id, ':yo2' => $mi_id, ':yo3' => $mi_id]);
    $contactos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Añadir URL completa a los avatares
    foreach($contactos as &$c) {
        $c['avatar_url'] = $c['avatar'] ? "http://10.148.34.90/PracticasDAM/TAREA8/uploads/" . $c['avatar'] : null;
    }
    
    echo json_encode($contactos);
}

// 2. OBTENER MENSAJES DE UNA CONVERSACIÓN
else if ($action == 'get_mensajes') {
    $otro_id = isset($_POST['chat_con']) ? intval($_POST['chat_con']) : 0;
    
    if ($otro_id > 0) {
        // Marcar como leídos
        $pdo->prepare("UPDATE mensajes SET leido = 1 WHERE remitente_id = ? AND destinatario_id = ?")->execute([$otro_id, $mi_id]);

        $sql = "SELECT * FROM mensajes 
                WHERE (remitente_id = :yo1 AND destinatario_id = :otro1) 
                   OR (remitente_id = :otro2 AND destinatario_id = :yo2)
                ORDER BY fecha ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':yo1' => $mi_id, ':otro1' => $otro_id, ':otro2' => $otro_id, ':yo2' => $mi_id]);
        $mensajes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode($mensajes);
    }
}

// 3. ENVIAR MENSAJE
else if ($action == 'enviar') {
    $destinatario_id = isset($_POST['destinatario_id']) ? intval($_POST['destinatario_id']) : 0;
    $mensaje = isset($_POST['mensaje']) ? trim($_POST['mensaje']) : '';

    if ($destinatario_id > 0 && !empty($mensaje)) {
        $stmt = $pdo->prepare("INSERT INTO mensajes (remitente_id, destinatario_id, asunto, mensaje, leido, fecha) VALUES (?, ?, 'Chat App', ?, 0, NOW())");
        if ($stmt->execute([$mi_id, $destinatario_id, $mensaje])) {
            echo json_encode(["success" => true]);
        } else {
            echo json_encode(["success" => false]);
        }
    }
}
?>