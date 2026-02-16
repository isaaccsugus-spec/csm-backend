<?php 
require_once 'db.php';
// Iniciar sesión antes de comprobarla
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// SEGURIDAD: Comprobar login
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit; 
}

$mi_id = $_SESSION['user_id'];// ID del usuario actual
$chat_con_id = $_GET['chat_con'] ?? null; // ID del usuario con quien chateo (viene por URL)

// ==========================================================================
// 1. BLOQUE AJAX (RESPUESTAS SILENCIOSAS)
// Este bloque se ejcuta cuando js hace una peticion 
//solo devuelve datos no carga la vista completa
// ==========================================================================

// envio de mensaje recive los datos por POST desde js
if (isset($_POST['ajax_send']) && $chat_con_id) {
    // VALIDACIÓN DE SEGURIDAd con el token CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error: Token inválido");
    }

    $mensaje = trim($_POST['mensaje']);
    if (!empty($mensaje)) {
        // INSERTAR MENSAJE en estado de no leido (0)
        $stmt = $pdo->prepare("INSERT INTO mensajes (remitente_id, destinatario_id, asunto, mensaje, leido) VALUES (:rem, :dest, 'Chat', :men, 0)");
        $stmt->execute([':rem' => $mi_id, ':dest' => $chat_con_id, ':men' => $mensaje]);
    }
    exit; 
}

// 1.2 CARGAR MENSAJES es ejecutado cada 2 segundos por js
if (isset($_POST['ajax_load']) && $chat_con_id) {
    
    // vereficación de seguridad con token CSRF 
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error: Token de seguridad inválido"); 
    }

    // ACTUALIZAR LECTURA amrcamos como leido el mensaje esto hace que salgan los doble check
    $pdo->prepare("UPDATE mensajes SET leido = 1 WHERE remitente_id = ? AND destinatario_id = ?")->execute([$chat_con_id, $mi_id]);
    // CONSULTA DE CHAT: Buscamos mensajes donde yo  soy remitente y el destinatario, O viceversa.
    $sql_chat = "SELECT * FROM mensajes 
                 WHERE (remitente_id = :yo1 AND destinatario_id = :otro1) 
                    OR (remitente_id = :otro2 AND destinatario_id = :yo2)
                 ORDER BY fecha ASC"; //ordenacion 
    $stmt = $pdo->prepare($sql_chat);
    $stmt->execute([':yo1' => $mi_id, ':otro1' => $chat_con_id, ':otro2' => $chat_con_id, ':yo2' => $mi_id]);
    $mensajes = $stmt->fetchAll();
    // RENDERIZAR MENSAJES EN HTML
    if (count($mensajes) > 0) {
        foreach($mensajes as $msg) {
            // Determinar si el mensaje es mío o del otro usuario para aplicar estilos
            $es_mio = ($msg->remitente_id == $mi_id);
            $clase = $es_mio ? 'message-mine' : 'message-other';
            // logica de los checks
            $checks = '';
            if($es_mio) {
                // Si leido=1 color azul (#53bdeb), si no gris (#999)
                $color = $msg->leido ? '#53bdeb' : '#999'; 
                $icono = $msg->leido ? '✓✓' : '✓';
                $checks = "<span style='font-size: 0.8rem; color: $color; margin-left: 5px;'>$icono</span>";
            }
            //burbuja de mensaje
            echo "<div class='message $clase'>" . nl2br(htmlspecialchars($msg->mensaje)) . "
                    <div class='d-flex justify-content-end align-items-center mt-1'>
                        <span class='msg-time'>" . date('H:i', strtotime($msg->fecha)) . "</span>$checks
                    </div></div>";
        }
    } else {
        echo "<div class='text-center text-muted mt-5'><small>No hay mensajes. ¡Saluda! 👋</small></div>";
    }
    exit; // Salir después de responder al AJAX
}

// ==========================================================================
// 2. MODO NORMAL HTMl pagina completa
// ==========================================================================
include 'header.php'; 

// --- OPTIMIZACIÓN SQL (SOLUCIÓN AL PROBLEMA N+1) ---
// Usamos una subconsulta para contar los mensajes no leídos en UNA sola petición a la BD
$sql_contactos = "SELECT DISTINCT u.id, u.username, u.avatar,
                  (SELECT COUNT(*) FROM mensajes m_count 
                   WHERE m_count.remitente_id = u.id 
                   AND m_count.destinatario_id = :yo_count 
                   AND m_count.leido = 0) as sin_leer
                  FROM usuarios u
                  JOIN mensajes m ON (u.id = m.remitente_id OR u.id = m.destinatario_id)
                  WHERE (m.remitente_id = :yo1 OR m.destinatario_id = :yo2) AND u.id != :yo3";

$stmt = $pdo->prepare($sql_contactos);
$stmt->execute([
    ':yo_count' => $mi_id, // Parámetro para la subconsulta
    ':yo1' => $mi_id, 
    ':yo2' => $mi_id, 
    ':yo3' => $mi_id
]);
$contactos = $stmt->fetchAll();
//logica de usuarios nuevos 

$paginas_usuario_chat = [];

if ($chat_con_id) {
    // Verificar si el usuario con quien chateo está en la lista de contactos recientes
    $en_lista = false;
    foreach($contactos as $c) { if ($c->id == $chat_con_id) $en_lista = true; }
    
    // Si chateo con alguien nuevo que no está en la lista de recientes
    if (!$en_lista) {
        // Aquí no optimizamos el count porque es un caso puntual (1 sola query extra)
        $stmt = $pdo->prepare("SELECT id, username, avatar, 0 as sin_leer FROM usuarios WHERE id = ?");
        $stmt->execute([$chat_con_id]);
        $nuevo = $stmt->fetch();
        if ($nuevo) array_unshift($contactos, $nuevo);
    }
    // Obtener datos del usuario con quien chateo para el header del chat
    foreach($contactos as $c) { if ($c->id == $chat_con_id) $usuario_chat = $c; }
    // Cargamos las publicaciones de este usuario para el boton "Ver Publicaciones"
    $stmtPages = $pdo->prepare("SELECT * FROM paginas WHERE user_id = :uid AND estado = 'publicado' ORDER BY fecha_creacion DESC");
    $stmtPages->execute([':uid' => $chat_con_id]);
    $paginas_usuario_chat = $stmtPages->fetchAll();
}
?>

<div class="container-fluid px-0">
    <div class="row mb-3 px-3">
        <div class="col-12 d-flex justify-content-between align-items-center">
            <h2>💬 Mis Conversaciones</h2>
            <a href="dashboard.php" class="btn btn-outline-secondary btn-sm rounded-pill">&larr; Volver al Panel</a>
        </div>
    </div>

    <div class="chat-container mx-3 mb-4">
        <div class="chat-sidebar">
            <div class="p-3 bg-light border-bottom fw-bold text-muted small">CONTACTOS</div>
            <?php if (count($contactos) > 0): ?>
                <?php foreach($contactos as $contacto): ?>
                    <?php 
                        // --- CORRECCIÓN: YA NO HACEMOS SQL AQUÍ ---
                        $noleidos = $contacto->sin_leer;
                        $tiene_foto = !empty($contacto->avatar) && file_exists(__DIR__ . "/uploads/" . $contacto->avatar);
                    ?>
                    <a href="buzon.php?chat_con=<?= $contacto->id ?>" class="text-decoration-none text-body">
                        <div class="contact-item d-flex align-items-center <?= ($chat_con_id == $contacto->id) ? 'active' : '' ?>">
                            <div class="me-3 position-relative">
                                <?php if ($tiene_foto): ?>
                                    <img src="uploads/<?= $contacto->avatar ?>" class="rounded-circle object-fit-cover" style="width: 40px; height: 40px;">
                                <?php else: ?>
                                    <div class="bg-secondary text-white rounded-circle d-flex justify-content-center align-items-center fw-bold" style="width: 40px; height: 40px;">
                                        <?= strtoupper(substr($contacto->username, 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if($noleidos > 0): ?><span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle"></span><?php endif; ?>
                            </div>
                            <div>
                                <div class="fw-bold"><?= htmlspecialchars($contacto->username) ?></div>
                                <?php if($noleidos > 0): ?><small class="text-danger fw-bold"><?= $noleidos ?> nuevos</small><?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="p-4 text-center text-muted">No tienes chats activos.</div>
            <?php endif; ?>
        </div>

        <div class="chat-main">
            <?php if ($chat_con_id && isset($usuario_chat)): ?>
                
                <div class="chat-header d-flex justify-content-between">
                    <div class="d-flex align-items-center">
                        <?php 
                            $tiene_foto_chat = !empty($usuario_chat->avatar) && file_exists(__DIR__ . "/uploads/" . $usuario_chat->avatar);
                        ?>
                        <?php if ($tiene_foto_chat): ?>
                            <img src="uploads/<?= $usuario_chat->avatar ?>" class="rounded-circle object-fit-cover me-2" style="width: 40px; height: 40px;">
                        <?php else: ?>
                            <div class="bg-primary text-white rounded-circle d-flex justify-content-center align-items-center me-2 fw-bold" style="width: 40px; height: 40px;">
                                <?= strtoupper(substr($usuario_chat->username, 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                        <h5 class="mb-0"><?= htmlspecialchars($usuario_chat->username) ?></h5>
                    </div>
                    
                    <button class="btn btn-outline-primary btn-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#modalPerfil">
                        📄 Ver Publicaciones
                    </button>
                </div>

                <div class="chat-messages" id="chatBox">
                    <div class="text-center mt-5"><div class="spinner-border text-primary" role="status"></div></div>
                </div>

                <div class="chat-input-area">
                    <form id="formEnviar" class="d-flex">
                        <input type="hidden" id="chatConId" value="<?= $chat_con_id ?>">
                        <input type="hidden" id="csrfToken" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        
                        <input type="text" id="inputMensaje" class="form-control me-2 rounded-pill" placeholder="Escribe un mensaje..." required autocomplete="off" autofocus>
                        <button type="submit" class="btn btn-success rounded-circle"><i class="bi bi-send-fill"></i></button>
                    </form>
                </div>

            <?php else: ?>
                <div class="h-100 d-flex flex-column justify-content-center align-items-center text-muted">
                    <div style="font-size: 4rem;">💬</div>
                    <h3>Selecciona un chat</h3>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($chat_con_id && isset($usuario_chat)): ?>
<div class="modal fade" id="modalPerfil" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Artículos de <?= htmlspecialchars($usuario_chat->username) ?></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php if(count($paginas_usuario_chat) > 0): ?>
            <div class="list-group">
                <?php foreach($paginas_usuario_chat as $pag): ?>
                    <a href="index.php?ruta=<?= $pag->slug ?>" target="_blank" class="list-group-item list-group-item-action">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1 text-primary"><?= htmlspecialchars($pag->titulo) ?></h6>
                            <small><?= date('d/m/Y', strtotime($pag->fecha_creacion)) ?></small>
                        </div>
                        <small class="text-muted">Clic para leer</small>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center">Este usuario no tiene artículos publicados.</div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php include 'footer.php'; ?>

<script>
    
document.addEventListener("DOMContentLoaded", function() {
    var chatBox = document.getElementById("chatBox");
    var chatConId = document.getElementById("chatConId") ? document.getElementById("chatConId").value : null;
    
    if (!chatConId) return;

    // Obtenemos el token de manera segura desde el input hidden
    var token = document.getElementById('csrfToken') ? document.getElementById('csrfToken').value : '';
    // Función para cargar mensajes
    function cargarMensajes() {
        var formData = new FormData();
        formData.append('ajax_load', '1');
        formData.append('csrf_token', token);// seguridad con token CSRF en ajax

        fetch('buzon.php?chat_con=' + chatConId, {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(html => {
            // Verificamos si el usuario está al final del chat antes de actualizar
            var esAbajo = (chatBox.scrollHeight - chatBox.scrollTop === chatBox.clientHeight);
            var htmlActual = chatBox.innerHTML;
            
            // Solo actualizar si hay cambios y no hay error de token
            if(html !== htmlActual && !html.includes("Error: Token")) {
                chatBox.innerHTML = html;
                // Si estaba al final, mantener el scroll abajo
                if (esAbajo || htmlActual.includes("spinner-border")) {
                    chatBox.scrollTop = chatBox.scrollHeight;
                }
            }
        });
    }

    document.getElementById("formEnviar").addEventListener("submit", function(e) {
        e.preventDefault();
        var input = document.getElementById("inputMensaje");
        var mensaje = input.value;
        if (mensaje.trim() === "") return;

        var formData = new FormData();
        formData.append('ajax_send', '1');
        formData.append('mensaje', mensaje);
        formData.append('csrf_token', token); // Usamos la variable capturada

        fetch('buzon.php?chat_con=' + chatConId, { method: 'POST', body: formData })
            .then(() => {
                input.value = "";
                cargarMensajes();
                setTimeout(() => chatBox.scrollTop = chatBox.scrollHeight, 100);
            });
    });

    cargarMensajes(); 
    setInterval(cargarMensajes, 2000); 
});
</script>