<?php
require 'db.php';
// Iniciar sesión para saber quién está haciendo la petición de borrado
session_start();

// SOLO ACEPTAMOS PETICIONES POST CON TOKEN VÁLIDO
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Verificar Token esto evita que un tercero haga peticiones de borrado sin permiso  de el usuario
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error de seguridad: Token inválido.");
    }

    // 2. Verificar ID y Usuario
    if (isset($_SESSION['user_id']) && isset($_POST['id'])) {
        $id = $_POST['id'];
        $user_id = $_SESSION['user_id'];
        
        // Detectar si es admin para permitir borrar cualquier cosa
        $stmtRol = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
        $stmtRol->execute([$user_id]);
        $soy_admin = ($stmtRol->fetchColumn() === 'admin');

        if ($soy_admin) {
            //caso a
            // si es admin puede borrar cualquier página
            $stmt = $pdo->prepare("DELETE FROM paginas WHERE id = :id");
            $stmt->execute([':id' => $id]);
        } else {
            //caso b
            // si no es admin solo puede borrar sus propias páginas
            $stmt = $pdo->prepare("DELETE FROM paginas WHERE id = :id AND user_id = :uid");
            $stmt->execute([':id' => $id, ':uid' => $user_id]);
        }
        // Mensaje de éxito
        $_SESSION['flash'] = "Página eliminada correctamente.";
    }
}
// Redirigir de vuelta al dashboard
header("Location: dashboard.php");
exit;
?>