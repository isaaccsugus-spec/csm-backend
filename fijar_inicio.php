<?php
require 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

// SOLO POST PROTEGIDO
if ($_SERVER["REQUEST_METHOD"] == "POST") {
// Verificar CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error de seguridad.");
    }
/// Obtener Datos
    $id_pagina = $_POST['id'] ?? null;
    $user_id = $_SESSION['user_id'];

    if ($id_pagina) {
        $stmtRol = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
        $stmtRol->execute([$user_id]);
        $soy_admin = ($stmtRol->fetchColumn() === 'admin');

        // Verificar Permisos
        if ($soy_admin) {
            $stmt = $pdo->prepare("SELECT id, es_inicio FROM paginas WHERE id = ?");
            $stmt->execute([$id_pagina]);
        } else {
            $stmt = $pdo->prepare("SELECT id, es_inicio FROM paginas WHERE id = ? AND user_id = ?");
            $stmt->execute([$id_pagina, $user_id]);
        }
        
        $pagina = $stmt->fetch();
// Cambiar Estado de Portada
        if ($pagina) {
            if ($pagina->es_inicio == 1) {
                // quitar de portada si ya es portada
                $pdo->prepare("UPDATE paginas SET es_inicio = 0 WHERE id = ?")->execute([$id_pagina]);
                $_SESSION['flash'] = "Quitado de portada.";
            } else {
                // establecer como portada remplaza la anterior 
                $pdo->query("UPDATE paginas SET es_inicio = 0"); 
                $pdo->prepare("UPDATE paginas SET es_inicio = 1 WHERE id = ?")->execute([$id_pagina]);
                $_SESSION['flash'] = "¡Nueva portada!";
            }
        }
    }
}

header("Location: dashboard.php");
exit;
?>