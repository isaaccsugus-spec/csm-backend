<?php
header('Content-Type: application/json');
require_once '../db.php'; 

$username = $_POST['username'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (empty($username) || empty($email) || empty($password)) {
    echo json_encode(["success" => false, "message" => "Faltan datos por rellenar"]);
    exit;
}

// 1. Comprobar si el email o usuario ya existe
$stmtCheck = $conn->prepare("SELECT id FROM usuarios WHERE email = ? OR username = ?");
$stmtCheck->bind_param("ss", $email, $username);
$stmtCheck->execute();
$stmtCheck->store_result();

if ($stmtCheck->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "El usuario o email ya están registrados"]);
    $stmtCheck->close();
    exit;
}
$stmtCheck->close();

// 2. Insertar el nuevo usuario
// Nota: Por seguridad, se recomienda encriptar la contraseña con password_hash().
// Dependiendo de cómo lo tengas en login.php, aquí lo guardaremos en texto plano si tu login lo lee en plano, 
// o encriptado si tu login usa password_verify(). Lo pondré directo para mantener compatibilidad con tu sistema actual.
$rol = 'user'; 
$avatar = 'default.png'; // Avatar por defecto

$stmt = $conn->prepare("INSERT INTO usuarios (username, email, password, rol, avatar) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $username, $email, $password, $rol, $avatar);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Usuario creado correctamente"]);
} else {
    echo json_encode(["success" => false, "message" => "Error al crear el usuario en la BD"]);
}

$stmt->close();
$conn->close();
?>