<?php 
require 'db.php';

// SEGURIDAD
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error de seguridad: Token inválido.");
    }
}
// inicio de la sesion en caso de que no esté iniciada redirigimos al login
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$user_id = $_SESSION['user_id'];
$mensaje = "";
$tipo_mensaje = "";

// PROCESAR FORMULARIO
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nuevo_user = trim($_POST['username']);
    $nueva_pass = $_POST['password'];
    
    // 1. POR DEFECTO: El avatar actual (viene de un input hidden)
    $nombre_avatar = $_POST['avatar_actual']; 
    $error_proceso = false;

    // 2. GESTIÓN DE AVATAR (Con nueva función)
    $resultado_img = subirImagen($_FILES['avatar'], 'user'); // Prefijo 'user'

    if (!$resultado_img['ok']) {
        // Error de subida
        $mensaje = $resultado_img['error'];
        $tipo_mensaje = "danger";
        $error_proceso = true;
    } elseif ($resultado_img['nombre'] !== null) {
        // Si se subió foto nueva correctamente, actualizamos
        $nombre_avatar = $resultado_img['nombre'];
        $_SESSION['avatar'] = $nombre_avatar; // Actualizamos la sesión para ver el cambio al instante
    }
    // Si $resultado_img['nombre'] es null, mantenemos el $nombre_avatar antiguo.

    // 3. VALIDAR PASSWORD (Si se escribió algo)
    if (!empty($nueva_pass) && !$error_proceso) {
        if (strlen($nueva_pass) < 8 || !preg_match('/[A-Z]/', $nueva_pass) || !preg_match('/[0-9]/', $nueva_pass)) {
            $mensaje = "La nueva contraseña es débil (Mín 8 caracteres, 1 mayúscula, 1 número).";
            $tipo_mensaje = "danger";
            $error_proceso = true;
        }
    }

    // 4. ACTUALIZAR BD
    if (!empty($nuevo_user) && !$error_proceso) {
        try {
            if (!empty($nueva_pass)) {
                // Si hay nueva contraseña, la hasheamos
                $pass_hash = password_hash($nueva_pass, PASSWORD_DEFAULT);
                $sql = "UPDATE usuarios SET username = ?, password = ?, avatar = ? WHERE id = ?";
                $params = [$nuevo_user, $pass_hash, $nombre_avatar, $user_id];
            } else {
                // Si no, solo actualizamos usuario y avatar
                $sql = "UPDATE usuarios SET username = ?, avatar = ? WHERE id = ?";
                $params = [$nuevo_user, $nombre_avatar, $user_id];
            }

            $pdo->prepare($sql)->execute($params);
            
            $_SESSION['username'] = $nuevo_user; 
            $mensaje = "¡Perfil actualizado con éxito!";
            $tipo_mensaje = "success";
            
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $mensaje = "Error: Ese nombre de usuario ya existe.";
            } else {
                $mensaje = "Error al actualizar la base de datos.";
            }
            $tipo_mensaje = "danger";
        }
    }
}

// OBTENER DATOS ACTUALES
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->execute([$user_id]);
$usuario = $stmt->fetch();

include 'header.php'; 
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-primary text-white p-4 text-center border-0">
                <h3 class="mb-0 fw-bold"><i class="bi bi-person-gear me-2"></i> Mi Perfil</h3>
            </div>
            
            <div class="card-body p-5 bg-white">
                <?php if($mensaje): ?>
                    <div class="alert alert-<?= $tipo_mensaje ?> text-center rounded-pill mb-4 shadow-sm"><?= $mensaje ?></div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <!-- SEGURIDAD: TOKEN CSRF como input hidden -->
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="avatar_actual" value="<?= $usuario->avatar ?>">

                    <div class="text-center mb-4 position-relative">
                        <div class="d-inline-block position-relative">
                            <?php if ($usuario->avatar && file_exists("uploads/".$usuario->avatar)): ?>
                                <img src="uploads/<?= $usuario->avatar ?>" class="rounded-circle shadow object-fit-cover" style="width: 130px; height: 130px; border: 4px solid white;">
                            <?php else: ?>
                                <div class="rounded-circle bg-light text-primary d-flex align-items-center justify-content-center mx-auto shadow" style="width: 130px; height: 130px; font-size: 3.5rem; border: 4px solid white;">
                                    <?= strtoupper(substr($usuario->username, 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <label for="avatarInput" class="position-absolute bottom-0 end-0 bg-white text-primary rounded-circle shadow p-2" style="cursor: pointer; width: 40px; height: 40px; display: grid; place-items: center;"><i class="bi bi-camera-fill"></i></label>
                            <input type="file" name="avatar" id="avatarInput" class="d-none" accept="image/*" onchange="previewImage(this)">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-muted small text-uppercase">Usuario</label>
                        <input type="text" name="username" class="form-control bg-light border-0" value="<?= htmlspecialchars($usuario->username) ?>" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-muted small text-uppercase">Nueva Contraseña</label>
                        <input type="password" name="password" class="form-control bg-light border-0" placeholder="Dejar vacío para mantener la actual">
                    </div>

                    <div class="d-grid gap-2 mt-5">
                        <button type="submit" class="btn btn-primary rounded-pill py-2 fw-bold shadow-sm">Guardar Cambios</button>
                        <a href="dashboard.php" class="btn btn-outline-secondary rounded-pill py-2 border-0">Volver</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Vista previa de imagen antes de subirla 
    //permite al usuario ver la imagen seleccionada antes de enviarla al servidor 
function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var img = input.parentElement.querySelector('img');
            if(img) img.src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
<?php include 'footer.php'; ?>