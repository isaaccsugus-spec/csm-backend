<?php 
require 'db.php';

// Si ya está logueado, fuera
if (isset($_SESSION['user_id'])) { header("Location: dashboard.php"); exit; }

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Recogemos datos (Limpiamos espacios)
    $nombre = trim($_POST['nombre']);
    $apellidos = trim($_POST['apellidos']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']); 
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password']; 
    $codigo_admin = $_POST['codigo_admin']; 

    // 2. Validaciones
    if (empty($nombre) || empty($apellidos) || empty($email) || empty($username) || empty($password) || empty($confirm_password)) {
        $error = "Por favor, rellena todos los campos obligatorios.";
    
    // Validar que las contraseñas coincidan
    } elseif ($password !== $confirm_password) {
        $error = "Las contraseñas no coinciden.";

    } else {
        // 3. Comprobar duplicados
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE username = :user OR email = :email");
        $stmt->execute([':user' => $username, ':email' => $email]);
        
        if ($stmt->rowCount() > 0) {
            $error = "El usuario o el email ya están registrados.";
        } else {
            // 4. Lógica de Roles
            $rol = 'user';
            if ($codigo_admin === "Administrador1") { 
                $rol = 'admin';
            }

            // 5. Encriptar y Guardar
            $hash = password_hash($password, PASSWORD_BCRYPT);
            
            $sql = "INSERT INTO usuarios (nombre, apellidos, email, username, password, rol) 
                    VALUES (:nom, :ape, :em, :user, :pass, :rol)";
            $stmt = $pdo->prepare($sql);
            
            if ($stmt->execute([':nom'=>$nombre, ':ape'=>$apellidos, ':em'=>$email, ':user'=>$username, ':pass'=>$hash, ':rol'=>$rol])) {
                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['username'] = $username;
                $_SESSION['flash'] = "¡Cuenta creada! Rol asignado: " . strtoupper($rol);
                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Error al registrar en la base de datos.";
            }
        }
    }
}

include 'header.php'; 
?>

<div class="row g-0 bg-white rounded-5 overflow-hidden shadow-lg border" style="min-height: 650px; margin-top: 1rem; margin-bottom: 3rem;">
    
    <div class="col-lg-5 d-none d-lg-block p-0 position-relative" style="background-color: #1e1e2f;">
       <img src="img/login.jpg" class="w-100 h-100 object-fit-cover" style="position:absolute; top:0; left:0; filter: brightness(0.7);" alt="Bienvenida">
        
        <div class="position-absolute bottom-0 start-0 p-5 text-white" style="z-index: 2; background: linear-gradient(to top, rgba(0,0,0,0.9), transparent);">
            <h2 class="fw-bold mb-3 display-6">Únete a la comunidad.</h2>
            <p class="opacity-75 fs-5">Crea tu cuenta hoy y empieza a compartir tus historias con el mundo.</p>
            <div class="mt-4">
                <div class="d-flex align-items-center mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Publica artículos ilimitados</div>
                <div class="d-flex align-items-center mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Comenta y participa</div>
                <div class="d-flex align-items-center"><i class="bi bi-check-circle-fill text-success me-2"></i> Personaliza tu perfil</div>
            </div>
        </div>
    </div>

    <div class="col-lg-7 p-5">
        <div class="mx-auto" style="max-width: 500px;">
            <div class="text-center mb-4">
                <div class="bg-success bg-opacity-10 text-success rounded-circle d-inline-flex p-3 mb-3"><i class="bi bi-person-plus-fill fs-3"></i></div>
                <h3 class="fw-bold text-dark">Crear Cuenta Nueva</h3>
                <p class="text-muted small">Completa el formulario para registrarte.</p>
            </div>

            <?php if($error): ?>
                <div class="alert alert-danger rounded-4 d-flex align-items-center gap-2 mb-4 border-0 bg-danger bg-opacity-10 text-danger fw-bold small">
                    <i class="bi bi-exclamation-circle-fill"></i> <?= $error ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <?php if(isset($_SESSION['csrf_token'])): ?>
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold small text-uppercase text-muted">Nombre</label>
                        <input type="text" name="nombre" class="form-control bg-light border-0" value="<?= isset($_POST['nombre']) ? htmlspecialchars($_POST['nombre']) : '' ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold small text-uppercase text-muted">Apellidos</label>
                        <input type="text" name="apellidos" class="form-control bg-light border-0" value="<?= isset($_POST['apellidos']) ? htmlspecialchars($_POST['apellidos']) : '' ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small text-uppercase text-muted">Correo Electrónico</label>
                    <input type="email" name="email" class="form-control bg-light border-0" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold small text-uppercase text-muted">Nombre de Usuario (Login)</label>
                    <input type="text" name="username" class="form-control bg-light border-0" value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>" required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-4">
                        <label class="form-label fw-bold small text-uppercase text-muted">Contraseña</label>
                        <input type="password" name="password" class="form-control bg-light border-0" required>
                    </div>
                    
                    <div class="col-md-6 mb-4">
                        <label class="form-label fw-bold small text-uppercase text-muted">Repetir Contraseña</label>
                        <input type="password" name="confirm_password" class="form-control bg-light border-0" required>
                    </div>
                </div>

                <div class="mb-4">
                    <a class="text-decoration-none small text-muted d-block mb-1" data-bs-toggle="collapse" href="#collapseAdmin" role="button">
                        ¿Tienes código de administrador? <i class="bi bi-chevron-down"></i>
                    </a>
                    <div class="collapse <?= isset($_POST['codigo_admin']) && !empty($_POST['codigo_admin']) ? 'show' : '' ?>" id="collapseAdmin">
                        <input type="password" name="codigo_admin" class="form-control form-control-sm border mt-1" placeholder="Código secreto" value="<?= isset($_POST['codigo_admin']) ? htmlspecialchars($_POST['codigo_admin']) : '' ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 btn-lg rounded-pill mb-4 shadow-primary fw-bold">Registrarse</button>
                
                <div class="text-center border-top pt-4">
                    <span class="text-muted">¿Ya tienes cuenta?</span> 
                    <a href="login.php" class="text-primary fw-bold text-decoration-none">Inicia Sesión</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>