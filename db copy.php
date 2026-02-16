<?php
// --- DATOS DE CONEXIÓN ONLINE ---
// Estos datos te los da tu hosting (panel de control -> bases de datos MySQL)
$host = 'sql202.infinityfree.com';  // El "Hostname" o "Servidor"
$db   = 'if0_40899645_cms_tarea8';      // El "Nombre de la Base de Datos"
$user = 'if0_40899645';              // El "Usuario"
$pass = 'P58V3YQtG4';      // La contraseña del hosting (o la que crearas)
$charset = 'utf8mb4';

// NOTA: En servidores online no suele hacer falta poner el puerto ($port)
// porque usan el estándar (3306).

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // En producción es mejor no mostrar el error detallado al público
    die("Error de conexión con la base de datos."); 
}

// --- FUNCIÓN DE SEGURIDAD ANTI-XSS ---
function limpiarHTML($html) {
    $permitido = '<p><b><strong><i><em><u><br><ul><ol><li><h1><h2><h3><h4><h5><h6><img><blockquote><div><span><hr><table><thead><tbody>tr><th><td>';
    $html = strip_tags($html, $permitido);
    $html = preg_replace('/on[a-z]+="[^"]*"/i', '', $html);
    $html = preg_replace('/javascript:/i', '', $html);
    return $html;
}
?>