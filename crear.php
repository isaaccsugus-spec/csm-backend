<?php 
require 'db.php';

// SEGURIDAD DE TOKEN Y SESIÓN
// Verificamos el token CSRF antes de procesar el formulario para evitar ataques CSRF.
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error de seguridad: Token inválido.");
    }
}
// Iniciamos sesión si no está iniciada y verificamos que el usuario esté logueado.
if (session_status() === PHP_SESSION_NONE) { session_start(); }
//si no está logueado, redirigimos a login.php
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
//carga de categorías 
$categorias = $pdo->query("SELECT * FROM categorias")->fetchAll();
$error = "";
//procesamiento del formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Obtener y limpiar datos del formulario
    $titulo = trim($_POST['titulo']);
    // Usamos nuestra función personalizada limpiarHTML() para permitir formato (negrita, etc.) pero sin scripts maliciosos
    $contenido = isset($_POST['contenido']) ? limpiarHTML($_POST['contenido']) : '';
    $estado = $_POST['estado']; 
    $categoria_id = $_POST['categoria_id'];
    $user_id = $_SESSION['user_id'];

    // --- Gestion de subida de imagen ---
    $resultado_img = subirImagen($_FILES['imagen'], 'post');

    if (!$resultado_img['ok']) {
        // Solo entramos aquí si intentó subir algo y falló (ej: virus, .exe, o muy pesado)
        $error = $resultado_img['error'];
    } else {
        // Todo bien (o no subió nada, o subió una válida)
        $nombre_imagen = $resultado_img['nombre']; 
        //validacion de campos obligatorios
        if (!empty($titulo) && !empty($contenido)) {
            // Generar Slug único convirtiendo título a minúsculas y reemplazando espacios y caracteres especiales
            $slug = strtolower($titulo);
            $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug);
            $slug = trim($slug, '-');
            // Comprobamos si el slug ya existe en la base de datos
            $base_slug = $slug; $contador = 1;
            while(true) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM paginas WHERE slug = ?");
                $stmt->execute([$slug]);
                //si no existe, salimos del bucle
                if ($stmt->fetchColumn() == 0) break;
                //si existe, añadimos un sufijo numérico para hacerlo único hasta que no exista
                $slug = $base_slug . '-' . $contador++;
            }

           // --- INSERTAR EN BASE DE DATOS ---
            // Usamos sentencias preparadas para prevenir inyección SQL
            $stmt = $pdo->prepare("INSERT INTO paginas (user_id, titulo, contenido, slug, estado, categoria_id, imagen) VALUES (:uid, :tit, :cont, :slug, :est, :cat, :img)");
            $stmt->execute([':uid' => $user_id, ':tit' => $titulo, ':cont' => $contenido, ':slug' => $slug, ':est' => $estado, ':cat' => $categoria_id, ':img' => $nombre_imagen]);
            // mensaje de exito y redirecion al dashboard
            $_SESSION['flash'] = "¡Página creada correctamente!";
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Faltan campos obligatorios (Título o Contenido).";
        }
    }
}
include 'header.php'; 
?>

<div class="row justify-content-center">
    <div class="col-md-10">
        <h2 class="mb-4">Crear Nueva Página</h2>
        
        <?php if($error): ?><div class="alert alert-danger rounded-pill text-center mb-4"><?= $error ?></div><?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Título</label>
                    <input type="text" name="titulo" class="form-control" required placeholder="Ej: Quiénes Somos">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-bold">Categoría</label>
                    <select name="categoria_id" class="form-select">
                        <?php foreach($categorias as $cat): ?>
                            <option value="<?= $cat->id ?>"><?= htmlspecialchars($cat->nombre) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-bold">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="publicado">Publicado</option>
                        <option value="borrador">Borrador</option>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Imagen Destacada (Opcional)</label>
                <input type="file" name="imagen" class="form-control" accept="image/*">
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Contenido</label>
                <textarea name="contenido" id="contenido" class="form-control" required></textarea>
            </div>
            <div class="d-flex justify-content-between mb-5">
                <a href="dashboard.php" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar Página</button>
            </div>
        </form>
    </div>
</div>
<?php include 'footer.php'; ?>