<?php
// api/editar_articulo.php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
require_once '../db.php';

// Limpiamos cualquier salida previa (espacios o advertencias)
if (ob_get_length()) ob_clean();

$response = array();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? '';
    $user_id = $_POST['user_id'] ?? ''; 
    $titulo = $_POST['titulo'] ?? '';
    $contenido = $_POST['contenido'] ?? '';
    $categoria_id = $_POST['categoria_id'] ?? '';
    $estado = $_POST['estado'] ?? 'publicado';

    if (!empty($id) && !empty($user_id) && !empty($titulo) && !empty($contenido)) {
        
        $params = [
            ':tit' => limpiarHTML($titulo),
            ':cont' => limpiarHTML($contenido),
            ':cat' => $categoria_id,
            ':est' => $estado,
            ':id' => $id,
            ':uid' => $user_id
        ];

        $sqlImagen = "";
        if (isset($_FILES['imagen']) && $_FILES['imagen']['size'] > 0) {
            $resultado_subida = subirImagen($_FILES['imagen'], 'noticia');
            if ($resultado_subida['ok']) {
                $sqlImagen = ", imagen = :img"; 
                $params[':img'] = $resultado_subida['nombre'];
            }
        }

        $sql = "UPDATE paginas SET 
                titulo = :tit, 
                contenido = :cont, 
                categoria_id = :cat, 
                estado = :est 
                $sqlImagen 
                WHERE id = :id AND user_id = :uid";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $response = ['success' => true, 'message' => 'Actualizado'];
        } catch (Exception $e) {
            $response = ['success' => false, 'message' => 'Error SQL: ' . $e->getMessage()];
        }
    } else {
        $response = ['success' => false, 'message' => 'Datos incompletos'];
    }
} else {
    $response = ['success' => false, 'message' => 'Metodo no permitido'];
}

// Enviamos la respuesta y terminamos
echo json_encode($response);
exit();