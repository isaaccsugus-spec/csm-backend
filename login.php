<?php 
require 'db.php';

// INICIO SESIÓN MANUALMENTE AQUÍ
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// 1. SI YA ESTOY LOGUEADO, REDIRIGIR
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

// 2. PROCESAR LOGIN
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // --- SEGURIDAD: CHECK TOKEN --- 
    //se genera un token CSRF al cargar el formulario y se almacena en la sesión 
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error de seguridad: Token inválido. Recarga la página.");
    }
    // limpiar los datos y realizar la consulta para procesar el login
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE username = :user");
    $stmt->execute([':user' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user->password)) {
        session_regenerate_id(true); 
        $_SESSION['user_id'] = $user->id;
        $_SESSION['username'] = $user->username;
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Usuario o contraseña incorrectos.";
    }
}

// 3. CARGAMOS EL DISEÑO
include 'header.php'; 
?>

<div class="row g-0 align-items-center bg-white rounded-5 overflow-hidden shadow-lg border" style="min-height: 600px; margin-top: 1rem; margin-bottom: 3rem;">
    <div class="col-lg-6 d-none d-lg-block p-0 position-relative h-100" style="min-height: 600px;">
       <img src="img/registro.jpg" class="w-100 h-100 object-fit-cover" style="position:absolute; top:0; left:0; filter: brightness(0.6);" alt="Comunidad">
        <div class="position-absolute bottom-0 start-0 p-5 text-white" style="z-index: 2; background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);">
            <h2 class="fw-bold mb-3 display-6">Bienvenido de nuevo.</h2>
            <p class="opacity-75 fs-5">Gestiona tu contenido, responde a tus seguidores y analiza tus métricas desde un solo lugar.</p>
        </div>
    </div>

    <div class="col-lg-6 p-5">
        <div class="mx-auto" style="max-width: 400px;">
            <div class="text-center mb-5">
                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex p-3 mb-3"><i class="bi bi-shield-lock-fill fs-3"></i></div>
                <h3 class="fw-bold text-dark">Iniciar Sesión</h3>
                <p class="text-muted">Introduce tus credenciales para acceder.</p>
            </div>

            <?php if($error): ?>
                <div class="alert alert-danger rounded-4 d-flex align-items-center gap-2 mb-4 border-0 bg-danger bg-opacity-10 text-danger fw-bold">
                    <i class="bi bi-exclamation-circle-fill"></i> <?= $error ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                <div class="mb-4">
                    <label class="form-label fw-bold small text-uppercase text-muted">Usuario</label>
                    <input type="text" name="username" class="form-control form-control-lg bg-light border-0" placeholder="Ej. usuario123" required>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold small text-uppercase text-muted">Contraseña</label>
                    <input type="password" name="password" class="form-control form-control-lg bg-light border-0" placeholder="••••••••" required>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 btn-lg rounded-pill mb-4 shadow-primary fw-bold">Entrar al Panel</button>
                
                <div class="text-center border-top pt-4">
                    <span class="text-muted">¿No tienes cuenta?</span> 
                    <a href="registro.php" class="text-primary fw-bold text-decoration-none">Regístrate gratis</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>