<?php
// db.php

// 1. CARGAMOS LIBRERÍAS usada pra limpiar HTML
require_once __DIR__ . '/vendor/autoload.php';

// VARIABLES DE CONEXIÓN
$host = '127.0.0.1';
$port = '3307';      
$db   = 'pruebas';    
$user = 'root';
$pass = ''; 
$charset = 'utf8mb4';
// DSN (Data Source Name) cadena de conexión dice a PDO cómo conectarse a la base de datos
$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
// OPCIONES DE CONEXIÓN
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
    PDO::ATTR_EMULATE_PREPARES   => false,
];
//intento de conexión
try {
    // instantiar PDO lo usaremos en todo el proyecto
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    //mensaje de error en caso de que falle la conexión
    die("Error de conexion: " . $e->getMessage());
}

// INICIO DE SESIÓN y creación de TOKEN CSRF
//si ña sesopm no está iniciada, la iniciamos 
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// TOKEN CSRF
//generamos un token CSRF si no existe este sera revisado en todos los formularios para evitar acciones falsas 
if (empty($_SESSION['csrf_token'])) {
    if (function_exists('random_bytes')) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
}

// ---------------------------------------------------------
// FUNCIÓN 1: LIMPIEZA DE HTML anti XSS 
// ---------------------------------------------------------
//recibe un string HTML (con posibles scripts) y devuelve el HTML limpio
function limpiarHTML($html) {
    if (empty($html)) return '';
    // Configuración de HTMLPurifier
    $config = HTMLPurifier_Config::createDefault();
    $config->set('HTML.Doctype', 'HTML 4.01 Transitional'); 
    //lista de permitidos 
    $config->set('HTML.Allowed', 'p,b,strong,i,em,u,a[href|title|target],ul,ol,li,br,span[style|class],img[src|width|height|alt|class],h1,h2,h3,h4,h5,h6,blockquote,div[class|style],table[class],thead,tbody,tr,th,td');
   //configuraciones adicionales
    $config->set('Attr.AllowedClasses', null); 
    $config->set('Attr.AllowedFrameTargets', ['_blank']);
    $config->set('Cache.DefinitionImpl', null); // Descomentar si falla caché en XAMPP
    //ejecutar purificador
    $purifier = new HTMLPurifier($config);
    return $purifier->purify($html);
}

// ---------------------------------------------------------
// FUNCIÓN 2: SUBIDA DE IMÁGENES 
// ---------------------------------------------------------
//maneja la subida de imágenes con validaciones y renombrado
function subirImagen($archivo, $prefijo = 'post') {

    // Retorna array: ['ok' => bool, 'nombre' => string|null, 'error' => string|null]
    
    // Si el usuario no seleccionó archivo, NO es un error.
    if (!isset($archivo) || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'nombre' => null, 'error' => null];
    }

    // 1. Validar errores de subida
    if ($archivo['error'] !== 0) {
        return ['ok' => false, 'error' => 'Error genérico al subir archivo.'];
    }
 
    // 2. Validar Peso (2MB) 
    if ($archivo['size'] > 2 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'La imagen es muy pesada (Máx 2MB).'];
    }

    // 3. Validación MIME (Magic Bytes revisa que el archivo sea realmente una imagen y no un archivo renombrado) 
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime_real = $finfo->file($archivo['tmp_name']);
    
    $mimes_permitidos = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png', 
        'image/webp' => 'webp',
        'image/gif'  => 'gif'
    ];
    // Verificar si el MIME real está en la lista de permitidos
    if (!array_key_exists($mime_real, $mimes_permitidos)) {
        return ['ok' => false, 'error' => "Formato no válido ($mime_real)."];
    }

    // 4. Generar nombre único esto cambia el nombre del archivo al subirse 
    $ext = $mimes_permitidos[$mime_real];
    // Aseguramos que la carpeta exista
    if (!is_dir(__DIR__ . '/uploads')) mkdir(__DIR__ . '/uploads', 0755, true);
    
    $nombre_final = $prefijo . "_" . time() . "_" . rand(100,999) . "." . $ext;
    
    // 5. Mover archivo a la carpeta uploads/
    if (move_uploaded_file($archivo['tmp_name'], __DIR__ . "/uploads/" . $nombre_final)) {
        return ['ok' => true, 'nombre' => $nombre_final, 'error' => null];
    } else {
        return ['ok' => false, 'error' => 'Error al guardar el archivo en el servidor.'];
    }
}
?>