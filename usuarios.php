<?php 
require 'db.php';

// 1. SEGURIDAD: SOLO ADMIN PUEDE ENTRAR AQUÍ
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$user_id = $_SESSION['user_id'];

// Comprobamos si es admin de verdad
$stmt = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
$stmt->execute([$user_id]);
if ($stmt->fetchColumn() !== 'admin') {
    header("Location: dashboard.php"); 
    exit; 
}

// 2. LÓGICA DE ACCIONES (PROTEGIDAS CON TOKEN Y POST)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && isset($_POST['id'])) {
    
    // VERIFICAR TOKEN
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error de seguridad: Token inválido.");
    }

    $target_id = $_POST['id'];
    
    // Protección: No puedes borrarte ni cambiarte el rol a ti mismo
    if ($target_id != $user_id) {
        
        // --- BORRAR USUARIO ---
        if ($_POST['accion'] == 'borrar') {
            // Borramos al usuario (sus posts y likes se borran en cascada si la BD está bien configurada, 
            // si no, habría que borrar manual, pero asumiremos que sí)
            $pdo->prepare("DELETE FROM usuarios WHERE id = ?")->execute([$target_id]);
            $_SESSION['flash'] = "Usuario eliminado correctamente.";
        }
        
        // --- CAMBIAR ROL ---
        if ($_POST['accion'] == 'rol') {
            $stmt = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
            $stmt->execute([$target_id]);
            $rol_actual = $stmt->fetchColumn();
            
            $nuevo_rol = ($rol_actual == 'admin') ? 'user' : 'admin';
            
            $pdo->prepare("UPDATE usuarios SET rol = ? WHERE id = ?")->execute([$nuevo_rol, $target_id]);
            $_SESSION['flash'] = "Rol actualizado a " . strtoupper($nuevo_rol);
        }
    } else {
        $_SESSION['flash'] = "No puedes realizar acciones sobre tu propia cuenta.";
    }
    
    // Recargar para ver cambios
    header("Location: usuarios.php");
    exit;
}

// 3. OBTENER LISTA DE USUARIOS
$usuarios = $pdo->query("SELECT * FROM usuarios ORDER BY id DESC")->fetchAll();

include 'header.php'; 
?>

<div class="row justify-content-center">
    <div class="col-lg-10">
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold mb-0"><i class="bi bi-people-fill text-primary me-2"></i>Gestión de Usuarios</h2>
            <a href="dashboard.php" class="btn btn-outline-secondary rounded-pill px-4">Volver al Dashboard</a>
        </div>

        <?php if(isset($_SESSION['flash'])): ?>
            <div class="alert alert-success text-center rounded-pill mb-4 shadow-sm">
                <?= $_SESSION['flash']; unset($_SESSION['flash']); ?>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="py-3 ps-4 text-secondary small text-uppercase">Avatar</th>
                            <th class="py-3 text-secondary small text-uppercase">Nombre</th>
                            <th class="py-3 text-secondary small text-uppercase">Rol</th>
                            <th class="py-3 text-end pe-4 text-secondary small text-uppercase">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white">
                        <?php foreach($usuarios as $u): ?>
                        <tr class="<?= $u->id == $user_id ? 'bg-primary bg-opacity-10' : '' ?>">
                            
                            <td class="ps-4">
                                <?php if ($u->avatar && file_exists("uploads/".$u->avatar)): ?>
                                    <img src="uploads/<?= $u->avatar ?>" class="rounded-circle object-fit-cover shadow-sm" width="45" height="45">
                                <?php else: ?>
                                    <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 45px; height: 45px;">
                                        <?= strtoupper(substr($u->username, 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="fw-bold text-dark"><?= htmlspecialchars($u->username) ?></span>
                                <?php if($u->id == $user_id): ?>
                                    <span class="badge bg-primary ms-2">TÚ</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if($u->rol == 'admin'): ?>
                                    <span class="badge bg-danger rounded-pill px-3">ADMIN</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary bg-opacity-25 text-dark rounded-pill px-3">Usuario</span>
                                <?php endif; ?>
                            </td>

                            <td class="text-end pe-4">
                                <?php if($u->id != $user_id): ?>
                                    <div class="d-flex justify-content-end gap-2">
                                        
                                        <form method="POST" action="" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                            <input type="hidden" name="id" value="<?= $u->id ?>">
                                            <input type="hidden" name="accion" value="rol">
                                            <button type="submit" class="btn btn-sm btn-light border" title="Cambiar Rol">
                                                <i class="bi bi-arrow-repeat"></i>
                                            </button>
                                        </form>

                                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('¿Seguro? Se borrarán sus datos.');">
                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                            <input type="hidden" name="id" value="<?= $u->id ?>">
                                            <input type="hidden" name="accion" value="borrar">
                                            <button type="submit" class="btn btn-sm btn-light text-danger border" title="Eliminar Usuario">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        </form>

                                    </div>
                                <?php else: ?>
                                    <small class="text-muted fst-italic">Protegido</small>
                                <?php endif; ?>
                            </td>

                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="text-center mt-4 text-muted small">
            Total de usuarios registrados: <strong><?= count($usuarios) ?></strong>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>