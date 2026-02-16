<?php 
require 'db.php';

// SEGURIDAD TOKEN
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error de seguridad: Token inválido.");
    }
}
//vereficar si el usuario está logueado y obtener su id sinos enviar al login 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
// id de la página a editar
$id = $_GET['id'] ?? null;
$user_id = $_SESSION['user_id'];
$error = "";

// VERIFICAR PERMISOS Y CARGAR DATOS
//comporbar si el usuario es admin
$stmtRol = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
$stmtRol->execute([$user_id]);
$soy_admin = ($stmtRol->fetchColumn() === 'admin');

if ($soy_admin) {
//si es admin puede editar cualquier pagina
    $stmt = $pdo->prepare("SELECT * FROM paginas WHERE id = :id");
    $stmt->execute([':id' => $id]);
} else {
    //usuario normal solo puede editar sus propias paginas 
    // Añadimos "AND user_id = :uid" para asegurar la propiedad.
    $stmt = $pdo->prepare("SELECT * FROM paginas WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $id, ':uid' => $user_id]);
}

$pagina = $stmt->fetch();
//cargar categorias para el select
$categorias = $pdo->query("SELECT * FROM categorias")->fetchAll();

// PROCESAR FORMULARIO
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $titulo = trim($_POST['titulo']);
    //limpieza de el html permitiendo los formatos
    $contenido = limpiarHTML($_POST['contenido']);
    $estado = $_POST['estado']; 
    $categoria_id = $_POST['categoria_id'];
    //gestion de la imagen 
    // 1. POR DEFECTO: Mantenemos la imagen antigua
    $nombre_imagen = $pagina->imagen; 
    $proceso_ok = true;

    // 2. INTENTAMOS SUBIR NUEVA (Si la hay)
    $resultado_img = subirImagen($_FILES['imagen'], 'post');

    if (!$resultado_img['ok']) {
        // Falló la subida (archivo corrupto o muy pesado)
        $error = $resultado_img['error'];
        $proceso_ok = false;
    } else {
        // Subida correcta O no se subió nada
        if ($resultado_img['nombre'] !== null) {
            // Si el usuario subió una nueva, reemplazamos la variable
            $nombre_imagen = $resultado_img['nombre'];
        }
        // Si es null, nos quedamos con $nombre_imagen original (la vieja)
    }

    if ($proceso_ok) {
        // Recalcular Slug si cambió el título (Opcional, pero recomendable)
        $slug = strtolower($titulo);
        $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug);
        $slug = trim($slug, '-');
        $base_slug = $slug; $contador = 1;
        while(true) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM paginas WHERE slug = ? AND id != ?");
            $stmt->execute([$slug, $id]);
            if ($stmt->fetchColumn() == 0) break;
            $slug = $base_slug . '-' . $contador++;
        }

        // QUERY DINÁMICA SEGÚN ROL
        if ($soy_admin) {
            $sql = "UPDATE paginas SET titulo = :tit, contenido = :cont, slug = :slug, estado = :est, categoria_id = :cat, imagen = :img WHERE id = :id";
            $params = [':tit'=>$titulo, ':cont'=>$contenido, ':slug'=>$slug, ':est'=>$estado, ':cat'=>$categoria_id, ':img'=>$nombre_imagen, ':id'=>$id];
        } else {
            $sql = "UPDATE paginas SET titulo = :tit, contenido = :cont, slug = :slug, estado = :est, categoria_id = :cat, imagen = :img WHERE id = :id AND user_id = :uid";
            $params = [':tit'=>$titulo, ':cont'=>$contenido, ':slug'=>$slug, ':est'=>$estado, ':cat'=>$categoria_id, ':img'=>$nombre_imagen, ':id'=>$id, ':uid'=>$user_id];
        }
        $pdo->prepare($sql)->execute($params);
        
        $_SESSION['flash'] = "¡Cambios guardados!";
        header("Location: dashboard.php");
        exit;
    }
}

include 'header.php'; 
if (!$pagina) { echo "<div class='alert alert-danger'>Error de permisos o página no existe.</div>"; include 'footer.php'; exit; }
?>

<div class="row justify-content-center">
    <div class="col-md-10">
        <h2 class="mb-4">Editar Página</h2>
        
        <?php if($error): ?><div class="alert alert-danger rounded-pill text-center mb-4"><?= $error ?></div><?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Título</label>
                    <input type="text" name="titulo" class="form-control" value="<?= htmlspecialchars($pagina->titulo) ?>" required>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-bold">Categoría</label>
                    <select name="categoria_id" class="form-select">
                        <?php foreach($categorias as $cat): ?>
                            <option value="<?= $cat->id ?>" <?= $pagina->categoria_id == $cat->id ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat->nombre) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-bold">Estado</label>
                    <select name="estado" class="form-select">
                        <option value="publicado" <?= $pagina->estado == 'publicado' ? 'selected' : '' ?>>Publicado</option>
                        <option value="borrador" <?= $pagina->estado == 'borrador' ? 'selected' : '' ?>>Borrador</option>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Imagen (Opcional - Deja vacío para mantener)</label>
                <?php if($pagina->imagen && file_exists("uploads/".$pagina->imagen)): ?>
                    <div class="mb-2"><img src="uploads/<?= $pagina->imagen ?>" class="img-thumbnail" style="height: 100px;"></div>
                <?php endif; ?>
                <input type="file" name="imagen" class="form-control" accept="image/*">
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Contenido</label>
                <textarea name="contenido" id="contenido" class="form-control" required><?= $pagina->contenido ?></textarea>
            </div>
            <div class="d-flex justify-content-between mb-5">
                <a href="dashboard.php" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Actualizar Página</button>
            </div>
        </form>
    </div>
</div>
<?php include 'footer.php'; ?>