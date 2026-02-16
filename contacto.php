<?php 
require 'db.php';
// definimos que es una página pública
$es_publico = true; 
include 'header.php'; 
//si el usuario no está logueado no puede enviar mensajes
if (!isset($_SESSION['user_id'])) {
    echo "<div class='container mt-5 text-center'><div class='alert alert-warning'>Acceso restringido. <a href='login.php'>Inicia sesión</a></div></div>";
    include 'footer.php'; exit;
}
//datos remitente y destinatario 
$remitente_id = $_SESSION['user_id']; //usuario logueado
$destinatario_id = $_GET['para'] ?? null; // Intentamos capturar el destinatario de la URL (ej: contacto.php?para=5)
$nombre_destinatario = "";

if ($destinatario_id) {
    //caso respuesta a mensaje, cargamos nombre destinatario
    $stmt = $pdo->prepare("SELECT username FROM usuarios WHERE id = :id");
    $stmt->execute([':id' => $destinatario_id]);
    $user = $stmt->fetch();
    if ($user) $nombre_destinatario = $user->username;
} else {
    //caso nuevo mensaje, cargamos lista de usuarios
    $stmt = $pdo->prepare("SELECT id, username FROM usuarios WHERE id != :uid");
    $stmt->execute([':uid' => $remitente_id]);
    $usuarios = $stmt->fetchAll();
}
//procesar formulario (envío mensaje    )
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Validar token CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error de seguridad: Token inválido.");
    }
    // limpieza de datos 
    $dest_id = $_POST['destinatario_id'];
    $asunto = trim($_POST['asunto']);
    $mensaje = trim($_POST['mensaje']);
    //vereficar campos no vacíos
    if (!empty($asunto) && !empty($mensaje) && !empty($dest_id)) {
        //uso de secuencias preparadas para evitar inyecciones SQL
        $stmt = $pdo->prepare("INSERT INTO mensajes (remitente_id, destinatario_id, asunto, mensaje) VALUES (:rem, :dest, :asu, :men)");
        $stmt->execute([':rem' => $remitente_id, ':dest' => $dest_id, ':asu' => $asunto, ':men' => $mensaje]);
        echo "<div class='container mt-3'><div class='alert alert-success'>¡Mensaje enviado!</div></div>";
    }
}
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0 mt-4">
            <div class="card-header bg-primary text-white"><h3 class="mb-0">Redactar Mensaje</h3></div>
            <div class="card-body p-4">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                    <div class="mb-3">
                        <label class="form-label fw-bold">Para:</label>
                        <?php if($destinatario_id && $nombre_destinatario): ?>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($nombre_destinatario) ?>" disabled>
                            <input type="hidden" name="destinatario_id" value="<?= $destinatario_id ?>">
                        <?php else: ?>
                            <select name="destinatario_id" class="form-select" required>
                                <option value="" selected disabled>Selecciona un usuario...</option>
                                <?php foreach($usuarios as $u): ?><option value="<?= $u->id ?>"><?= htmlspecialchars($u->username) ?></option><?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3"><label class="form-label fw-bold">Asunto:</label><input type="text" name="asunto" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label fw-bold">Mensaje:</label><textarea name="mensaje" class="form-control" rows="5" required></textarea></div>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="dashboard.php" class="btn btn-secondary me-md-2">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Enviar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include 'footer.php'; ?>