<?php 
require 'db.php';

//si se envia algo por POST, comprobar token CSRF
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Error de seguridad: Token inválido.");
    }
}
//inicio de sesion para ver si esta logueado para permitir comentar o dar like
if (session_status() === PHP_SESSION_NONE) { session_start(); }
/// Obtener ruta y user ID
$ruta = $_GET['ruta'] ?? null;//slug de la pagina
$mi_id = $_SESSION['user_id'] ?? 0;//id de el usuario logueado (o 0 si no hay)

// PROCESAR COMENTARIO
//si se envia un comentario  si no esta logeado redirigir a login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nuevo_comentario']) && $ruta) {
    if (!$mi_id) { header("Location: login.php"); exit; }
    $comentario = trim($_POST['nuevo_comentario']);
    $pag_id = $_POST['pagina_id_comentario'];
    if (!empty($comentario)) {
        //limpiar comentario para evitar XSS
        $comentario = htmlspecialchars($comentario);
        //insertar comentario en la base de datos
        $stmt = $pdo->prepare("INSERT INTO comentarios (pagina_id, user_id, comentario) VALUES (:pid, :uid, :com)");
        $stmt->execute([':pid' => $pag_id, ':uid' => $mi_id, ':com' => $comentario]);
        // recargar la página para mostrar el nuevo comentario
        header("Location: index.php?ruta=" . $ruta); exit;
    }
}
// indica al header que es una pagina publica 
$es_publico = true; 
include 'header.php'; 
//filtros de busqueda y categorias 
$busqueda = $_GET['busqueda'] ?? null;
$ver_blog = $_GET['ver'] ?? null;
$filtro_cat = $_GET['cat'] ?? null; 
?>

<input type="hidden" id="global_csrf" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

<?php
// ==========================================
// CASO 1: VER PÁGINA INDIVIDUAL
// ==========================================
if ($ruta) {
    echo "<div class='row justify-content-center'><div class='col-lg-9'>"; 
    // consulta que trae el nombebre del autor y categoria
    $sql = "SELECT p.*, u.username as autor_nombre, c.nombre as categoria_nombre 
            FROM paginas p 
            LEFT JOIN usuarios u ON p.user_id = u.id 
            LEFT JOIN categorias c ON p.categoria_id = c.id
            WHERE p.slug = :slug AND p.estado = 'publicado'";// solo paginas publicadas
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':slug' => $ruta]);
    $pagina = $stmt->fetch();

    if ($pagina) {
        // contar visita si no se ha visto en esta sesion
        if(!isset($_SESSION["visto_".$pagina->id])) {
            $pdo->prepare("UPDATE paginas SET visitas = visitas + 1 WHERE id = ?")->execute([$pagina->id]);
            $_SESSION["visto_".$pagina->id] = true;
            $pagina->visitas++;
        }
        //logica de likes
        $tengo_like = false;
        if ($mi_id > 0) {
            //verificar si el usuario ya dio like
            $stmtLike = $pdo->prepare("SELECT id FROM likes WHERE user_id = :uid AND pagina_id = :pid");
            $stmtLike->execute([':uid' => $mi_id, ':pid' => $pagina->id]);
            $tengo_like = $stmtLike->rowCount() > 0;
        }
        //conteo total de likes
        $total_likes = $pdo->query("SELECT COUNT(*) FROM likes WHERE pagina_id = {$pagina->id}")->fetchColumn();
//obtener comentarios
        $sqlComm = "SELECT c.*, u.username, u.avatar FROM comentarios c JOIN usuarios u ON c.user_id = u.id WHERE c.pagina_id = :pid ORDER BY c.fecha DESC";
        $stmtComm = $pdo->prepare($sqlComm);
        $stmtComm->execute([':pid' => $pagina->id]);
        $comentarios_lista = $stmtComm->fetchAll();
        $total_comentarios = count($comentarios_lista);
        // URL actual para compartir en redes sociales
        $protocolo = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
        $url_actual = $protocolo . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
        $texto_compartir = urlencode("¡Mira este artículo: " . $pagina->titulo . "!");
        $url_encoded = urlencode($url_actual);

        // HEADER ARTÍCULO
        echo "<div class='text-center animate-in mb-5'>";
        if (!empty($pagina->categoria_nombre)) {
            echo "<a href='index.php?ver=blog&cat={$pagina->categoria_id}' class='badge bg-primary bg-opacity-10 text-primary mb-3 text-decoration-none px-3 py-2 rounded-pill fw-bold'>" . htmlspecialchars($pagina->categoria_nombre) . "</a>";
        }
        echo "<h1 class='display-4 fw-bold text-body mb-3'>" . htmlspecialchars($pagina->titulo) . "</h1>";
        
        // --- INFORMACIÓN AUTOR Y BOTÓN DE CHAT ---
        echo "<div class='d-flex justify-content-center align-items-center gap-3 text-muted small mt-4'>";
            echo "<div class='d-flex align-items-center bg-white border px-3 py-2 rounded-pill shadow-sm'>";
                echo "<i class='bi bi-person-fill text-primary me-2 fs-5'></i> <span class='fw-bold text-dark me-2'>" . htmlspecialchars($pagina->autor_nombre ?? 'Anónimo') . "</span>";
                
                // BOTÓN CHAT (Visible solo si no soy yo el autor)
                if(isset($pagina->user_id) && $mi_id != $pagina->user_id && $mi_id != 0) { 
                    echo "<a href='buzon.php?chat_con={$pagina->user_id}' class='btn btn-sm btn-success rounded-pill px-3 py-1 fw-bold' title='Enviar mensaje privado'><i class='bi bi-chat-dots-fill me-1'></i> Chat</a>"; 
                }
            echo "</div>";
            
            echo "<span>" . date('d M, Y', strtotime($pagina->fecha_creacion)) . "</span> • ";
            echo "<span>{$pagina->visitas} lecturas</span>";
        echo "</div></div>";
        // IMAGEN DESTACADA
        if ($pagina->imagen && file_exists("uploads/".$pagina->imagen)) {
            echo "<img src='uploads/{$pagina->imagen}' class='img-fluid rounded-4 mb-5 w-100 shadow-lg object-fit-cover animate-in' style='max-height: 500px;' alt='Imagen destacada'>";
        }
        
        // CONTENIDO
        echo "<div class='contenido-web bg-white p-5 rounded-4 shadow-sm mb-5 text-body' style='font-size: 1.1rem; line-height: 1.8;'>" . $pagina->contenido . "</div>";
        
        // FOOTER (Likes y Compartir)
        $clase_btn = $tengo_like ? 'btn-danger' : 'btn-outline-danger';
        $icono_btn = $tengo_like ? 'bi-heart-fill' : 'bi-heart';
        
        echo "<div class='d-flex flex-wrap align-items-center justify-content-between border-top pt-4 mb-5'>
                <div class='mb-2'>
                    <button onclick='darLike({$pagina->id})' id='btnLike{$pagina->id}' class='btn $clase_btn rounded-pill px-4 shadow-sm'>
                        <i class='bi $icono_btn' id='iconLike{$pagina->id}'></i> <span id='countLike{$pagina->id}' class='fw-bold ms-1'>$total_likes</span> Likes
                    </button>
                </div>
                <div class='d-flex gap-2 mb-2'>
                    <span class='text-muted me-2 align-self-center small fw-bold'>COMPARTIR:</span>
                    <a href='https://api.whatsapp.com/send?text=$texto_compartir%20$url_encoded' target='_blank' class='btn btn-success btn-sm rounded-circle d-flex align-items-center justify-content-center' style='width:36px;height:36px;'><i class='bi bi-whatsapp'></i></a>
                    <a href='https://twitter.com/intent/tweet?text=$texto_compartir&url=$url_encoded' target='_blank' class='btn btn-dark btn-sm rounded-circle d-flex align-items-center justify-content-center' style='width:36px;height:36px;'><i class='bi bi-twitter-x'></i></a>
                </div>
              </div>"; 

        // COMENTARIOS
        echo "<div class='bg-light p-4 p-md-5 rounded-4 mb-5'>";
        echo "<h4 class='fw-bold text-body mb-4'>Comentarios ($total_comentarios)</h4>";
        
        if(isset($_SESSION['user_id'])) {
            echo "<form method='POST' action='' class='mb-5'>
                    <input type='hidden' name='csrf_token' value='{$_SESSION['csrf_token']}'>
                    <input type='hidden' name='pagina_id_comentario' value='{$pagina->id}'>
                    <div class='form-floating mb-3'>
                        <textarea name='nuevo_comentario' class='form-control rounded-4' style='height: 100px' placeholder='Escribe...' required></textarea>
                        <label>Escribe tu comentario...</label>
                    </div>
                    <div class='text-end'><button type='submit' class='btn btn-primary rounded-pill px-4 fw-bold'>Publicar Comentario</button></div>
                  </form>";
        } else {
            echo "<div class='alert alert-white shadow-sm text-center rounded-4 py-3 mb-4'>🔒 <a href='login.php' class='fw-bold text-decoration-none'>Inicia sesión</a> para unirte a la conversación.</div>";
        }

        if($total_comentarios > 0) {
            foreach($comentarios_lista as $com) {
                $avatar_html = ($com->avatar && file_exists("uploads/".$com->avatar)) 
                    ? "<img src='uploads/{$com->avatar}' class='rounded-circle object-fit-cover shadow-sm' style='width: 50px; height: 50px;'>"
                    : "<div class='bg-primary text-white rounded-circle d-flex justify-content-center align-items-center fw-bold shadow-sm' style='width: 50px; height: 50px;'>".strtoupper(substr($com->username, 0, 1))."</div>";
                
                echo "<div class='d-flex mb-4 animate-in'>
                        <div class='me-3'>$avatar_html</div>
                        <div class='bg-white p-3 rounded-4 shadow-sm w-100 border'>
                            <div class='d-flex justify-content-between align-items-center mb-1'>
                                <h6 class='fw-bold text-dark mb-0'>" . htmlspecialchars($com->username) . "</h6>
                                <small class='text-muted' style='font-size: 0.75rem;'>" . date('d M Y, H:i', strtotime($com->fecha)) . "</small>
                            </div>
                            <p class='mb-0 text-secondary'>" . nl2br(htmlspecialchars($com->comentario)) . "</p>
                        </div>
                      </div>";
            }
        } else { echo "<div class='text-center text-muted py-3'>Sé el primero en comentar.</div>"; }
        echo "</div>";

    } else { echo "<div class='alert alert-warning text-center rounded-4 py-5'>Página no encontrada.</div>"; }
    
    echo "</div></div>"; 

// ==========================================
// CASO 2: LISTADO DEL BLOG (BÚSQUEDA / CATEGORÍA)
// ==========================================
} elseif ($busqueda || $ver_blog == 'blog' || $filtro_cat) {
    //consulta sql segun filtros
    $sql_conditions = ["estado = 'publicado'"]; $sql_params = []; $titulo_partes = [];
    if ($filtro_cat) {
        $cname = $pdo->query("SELECT nombre FROM categorias WHERE id = $filtro_cat")->fetchColumn();
        $titulo_partes[] = "Categoría: <strong>$cname</strong>";
        $sql_conditions[] = "categoria_id = :cat"; $sql_params[':cat'] = $filtro_cat;
    }
    if ($busqueda) {
        $titulo_partes[] = "Búsqueda: <em>$busqueda</em>";
        $sql_conditions[] = "titulo LIKE :q"; $sql_params[':q'] = "%$busqueda%";
    }
    $titulo_seccion = empty($titulo_partes) ? "Explorar Artículos" : implode(" + ", $titulo_partes);
    
    echo "<div class='d-flex align-items-center justify-content-between mb-5'>
            <h2 class='fw-bold text-body m-0'>$titulo_seccion</h2>
            <span class='badge bg-light text-dark border p-2'>Blog</span>
          </div>";
    //paginado 
    $paginas_por_hoja = 6; $pagina_actual = $_GET['pag'] ?? 1; $inicio = ($pagina_actual-1)*$paginas_por_hoja;
    $where = implode(" AND ", $sql_conditions);
    //consulta principal con conteo de likes y si tengo like
    $sql_listado = "SELECT p.*, 
                           (SELECT COUNT(*) FROM likes WHERE pagina_id = p.id) as total_likes_count, 
                           (SELECT COUNT(*) FROM likes WHERE pagina_id = p.id AND user_id = :uid_like) as tengo_like,
                           c.nombre as cat_nombre
                    FROM paginas p 
                    LEFT JOIN categorias c ON p.categoria_id = c.id
                    WHERE $where 
                    ORDER BY fecha_creacion asc 
                    LIMIT $inicio, $paginas_por_hoja";

    $stmt = $pdo->prepare($sql_listado);
    foreach ($sql_params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':uid_like', $mi_id);
    $stmt->execute();
    $entradas = $stmt->fetchAll();

    if ($entradas) {
        echo "<div class='row g-4'>";

        //bucle de entradas
        foreach($entradas as $pag) {
            $total_likes_lista = $pag->total_likes_count;
            $tengo_like_lista = ($pag->tengo_like > 0);
            $clase_btn_lista = $tengo_like_lista ? 'btn-danger' : 'btn-outline-danger';
            $icono_btn_lista = $tengo_like_lista ? 'bi-heart-fill' : 'bi-heart';
            
            $resumen = substr(strip_tags($pag->contenido), 0, 200) . "...";
            
            echo "<div class='col-md-4 d-flex'>
                    <div class='card w-100 border-0 shadow-sm hover-up'>
                        <div class='position-relative overflow-hidden' style='height: 220px;'>";
            
            if ($pag->imagen && file_exists("uploads/".$pag->imagen)) {
                echo "<img src='uploads/{$pag->imagen}' class='w-100 h-100 object-fit-cover transition-transform' alt='Portada'>";
            } else {
                echo "<div class='bg-light w-100 h-100 d-flex align-items-center justify-content-center text-muted'><i class='bi bi-image fs-1 opacity-25'></i></div>";
            }

            if($pag->cat_nombre) {
                echo "<span class='position-absolute top-0 end-0 m-3 badge bg-white text-primary shadow-sm rounded-pill'>{$pag->cat_nombre}</span>";
            }

            echo "      </div>
                        <div class='card-body d-flex flex-column p-4'>
                            <h3 class='h5 fw-bold mb-3'><a href='index.php?ruta={$pag->slug}' class='text-decoration-none text-body stretched-link'>" . htmlspecialchars($pag->titulo) . "</a></h3>
                            <p class='text-muted small flex-grow-1'>$resumen</p>
                            <div class='d-flex justify-content-between align-items-center mt-3 pt-3 border-top position-relative' style='z-index:2;'>
                                <small class='text-muted fw-bold'>" . date('d M', strtotime($pag->fecha_creacion)) . "</small>
                                <button onclick='darLike({$pag->id})' id='btnLike{$pag->id}' class='btn $clase_btn_lista btn-sm rounded-pill px-3'>
                                    <i class='bi $icono_btn_lista' id='iconLike{$pag->id}'></i> <span id='countLike{$pag->id}'>$total_likes_lista</span>
                                </button>
                            </div>
                        </div>
                    </div>
                  </div>";
        }
        echo "</div>";
        
        // Paginación
        $stmtC = $pdo->prepare("SELECT COUNT(*) FROM paginas WHERE $where");
        foreach ($sql_params as $k => $v) $stmtC->bindValue($k, $v);
        $stmtC->execute(); $total = $stmtC->fetchColumn();
        
        if($total > $paginas_por_hoja) {
            $params = $_GET; unset($params['pag']); $base = "index.php?".http_build_query($params);
            echo "<div class='d-flex justify-content-center my-5 gap-2'>";
            if($pagina_actual > 1) echo "<a href='$base&pag=".($pagina_actual-1)."' class='btn btn-white border shadow-sm rounded-circle d-flex align-items-center justify-content-center' style='width:40px;height:40px;'><i class='bi bi-chevron-left'></i></a>"; 
            if(($pagina_actual*$paginas_por_hoja) < $total) echo "<a href='$base&pag=".($pagina_actual+1)."' class='btn btn-white border shadow-sm rounded-circle d-flex align-items-center justify-content-center' style='width:40px;height:40px;'><i class='bi bi-chevron-right'></i></a>";
            echo "</div>";
        }

    } else { echo "<div class='text-center py-5'><div class='display-1 text-muted opacity-25 mb-3'><i class='bi bi-inbox'></i></div><h4 class='text-muted'>No se encontraron artículos.</h4></div>"; }

// ==========================================
// CASO 3: landimpage / PORTADA
// ==========================================
} else {
    // Buscamos si hay un artículo marcado como "Destacado en inicio" (es_inicio = 1)
    $stmt = $pdo->query("SELECT * FROM paginas WHERE es_inicio = 1 AND estado = 'publicado' LIMIT 1");
    $home = $stmt->fetch();
    
    echo "<div class='d-flex align-items-center py-5 animate-in' style='min-height: 70vh;'>";
    
    if ($home) {
        // LAYOUT 2 COLUMNAS (Texto / Imagen)
        echo "<div class='row align-items-center w-100 gx-5'>"; 
        
        // Columna Texto
        echo "<div class='col-lg-6 mb-5 mb-lg-0 order-2 order-lg-1'>";
            echo "<span class='badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2 mb-4 fw-bold tracking-wide shadow-sm'>✨ NOVEDAD DESTACADA</span>";
            echo "<h1 class='display-3 fw-bold mb-4 text-body lh-sm'>" . htmlspecialchars($home->titulo) . "</h1>";

            echo "<p class='lead text-muted mb-5' style='line-height: 1.8;'>" . strip_tags(substr($home->contenido, 0, 750)) . "...</p>";
            
            echo "<div class='d-flex gap-3'>
                    <a href='index.php?ruta={$home->slug}' class='btn btn-primary btn-lg rounded-pill px-5 py-3 shadow-lg fw-bold'>Leer Artículo <i class='bi bi-arrow-right ms-2'></i></a>
                  </div>";
        echo "</div>";

        // Columna Imagen (A la derecha, contenida para que no sea gigante)
        if ($home->imagen && file_exists("uploads/".$home->imagen)) {
            echo "<div class='col-lg-6 order-1 order-lg-2 mb-4 mb-lg-0 text-center'>";
                echo "<div class='position-relative d-inline-block rounded-5 shadow-lg overflow-hidden border border-4 border-white' style='transform: rotate(2deg); transition: transform 0.3s;'>
                        <img src='uploads/{$home->imagen}' class='img-fluid object-fit-cover bg-light' style='max-height: 500px; width: auto; max-width: 100%;' alt='Portada'>
                      </div>";
            echo "</div>";
        }
        echo "</div>"; 

    } else {
        // PORTADA GENÉRICA (en caso de que no haya artículo destacado)
        echo "<div class='w-100 text-center mx-auto' style='max-width: 800px;'>";
            echo "<div class='mb-4'><span class='d-inline-block p-3 rounded-circle bg-primary bg-opacity-10 text-primary mb-3'><i class='bi bi-feather fs-2'></i></span></div>";
            echo "<h1 class='display-2 fw-bold mb-3 text-body'>Tu voz, <span class='text-gradient'>tu historia.</span></h1>";
            echo "<p class='lead text-muted fs-4 mb-5 mx-auto' style='max-width: 600px;'>Una plataforma moderna en la cual podras escribir sobre el tema que tu quieras y depues podras medir su exito.</p>";
            echo "<div class='d-flex justify-content-center gap-3 mb-5'>";
            echo "<a href='index.php?ver=blog' class='btn btn-primary btn-lg rounded-pill px-5 py-3 shadow-lg fw-bold'>Explorar Blog</a>";
            if(!isset($_SESSION['user_id'])) { echo "<a href='registro.php' class='btn btn-white btn-lg rounded-pill px-5 py-3 shadow-sm border fw-bold text-body'>Unirse</a>"; }
            echo "</div>";
            echo "<div class='row g-4 pt-4 text-start justify-content-center'>";
            echo "<div class='col-md-4'><div class='d-flex align-items-center p-3 rounded-4 bg-white border shadow-sm'><i class='bi bi-lightning-fill text-warning fs-4 me-3'></i><div><h6 class='fw-bold mb-0 text-dark'>Rápido</h6><small class='text-muted'>Carga instantánea</small></div></div></div>";
            echo "<div class='col-md-4'><div class='d-flex align-items-center p-3 rounded-4 bg-white border shadow-sm'><i class='bi bi-shield-check text-success fs-4 me-3'></i><div><h6 class='fw-bold mb-0 text-dark'>Seguro</h6><small class='text-muted'>Datos protegidos</small></div></div></div>";
            echo "</div></div>";
    }
    echo "</div>"; 
}
?>

<?php include 'footer.php'; ?>
<script>
    //logica de la funcion de dar like a una pagina para cambiar el corazon y enviar el like peticion a ajax_like.php
function darLike(idPagina) {
    <?php if(!$mi_id): ?> window.location.href='login.php'; return; <?php endif; ?>
        //cambiar icono y contador de likes
    var btn = document.getElementById('btnLike' + idPagina); 
    var icn = document.getElementById('iconLike' + idPagina);
    var counter = document.getElementById('countLike' + idPagina);
    var esLike = btn.classList.contains('btn-danger');
    var numeroActual = parseInt(counter.innerText);
    if (esLike) {
        // si ya tiene like, quitarlo
        btn.classList.remove('btn-danger'); btn.classList.add('btn-outline-danger');
        icn.classList.remove('bi-heart-fill'); icn.classList.add('bi-heart');
        counter.innerText = Math.max(0, numeroActual - 1);
    } else {
        // si no tiene like, agregarlo
        btn.classList.remove('btn-outline-danger'); btn.classList.add('btn-danger');
        icn.classList.remove('bi-heart'); icn.classList.add('bi-heart-fill');
        counter.innerText = numeroActual + 1;
    }
    // enviar peticion AJAX para registrar el like en la base de datos
    var f = new FormData(); f.append('pagina_id', idPagina);
    var token = document.getElementById('global_csrf').value;
    // agregar token CSRF
    f.append('csrf_token', token);
    fetch('ajax_like.php', { method: 'POST', body: f });
}
</script>