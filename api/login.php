<?php
ob_start();
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require_once '../db.php'; 

$response = array();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    if (!isset($pdo)) {
        $response['success'] = false;
        $response['message'] = "Error: Fallo conexión BD";
    } else {
        // CAMBIO 1: Recibimos 'username' en lugar de email
        $username = $_POST['username']; 
        $password = $_POST['password'];

        // CAMBIO 2: Buscamos en la columna 'username'
        $sql = "SELECT * FROM usuarios WHERE username = :user LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':user' => $username]);

        $user = $stmt->fetch();

        if ($user) {
            // Verificamos contraseña
            if (password_verify($password, $user->password)) {
                $response['success'] = true;
                $response['message'] = "Login Correcto";
                $response['id'] = $user->id;
                $response['username'] = $user->username;
                $response['rol'] = $user->rol;
                $response['avatar'] = $user->avatar;
            } else {
                $response['success'] = false;
                $response['message'] = "Contraseña incorrecta";
            }
        } else {
            $response['success'] = false;
            $response['message'] = "Usuario '$username' no encontrado";
        }
    }
} else {
    $response['success'] = false;
    $response['message'] = "Método no permitido";
}

ob_clean(); 
echo json_encode($response);
?>