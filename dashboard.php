<?php 
require 'db.php';

// 1. SEGURIDAD Y SESIÓN Y ROL 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id'])) { 
    // si no está logueado, redirigir a login
    header("Location: login.php"); 
    exit; 
}
$user_id = $_SESSION['user_id'];

// --- DETECTAR ROL ya que si es admin ve todo si es usuario solo ve lo suyo ---
$stmtRol = $pdo->prepare("SELECT rol FROM usuarios WHERE id = ?");
$stmtRol->execute([$user_id]);
$mi_rol = $stmtRol->fetchColumn(); 
$soy_admin = ($mi_rol === 'admin');

// confihuración de paginación 
$registros_por_pagina = 10;
// obtener página actual si no está definida, por defecto 1
$pagina_actual = isset($_GET['pag']) ? (int)$_GET['pag'] : 1;
if ($pagina_actual < 1) $pagina_actual = 1;
// calcular el inicio del registro 
$inicio = ($pagina_actual - 1) * $registros_por_pagina;

include 'header.php'; 

// =========================================================
// ESTADÍSTICAS GLOBALES (Optimizadas con SQL)
// =========================================================
// Aquí definimos el filtro SQL base ($where) que usaremos en todas las consultas.
if ($soy_admin) {
    //si es admin ve todo 
    $where = "1=1";
    $params = [];
} else {
    //si es usuario ve solo lo suyo
    $where = "user_id = :uid";
    $params = [':uid' => $user_id];
}

// Consulta rápida de Totales (Suma directa en BD) nos permite ocargar totales visitas likes o borradores 
$sqlStats = "SELECT 
                COUNT(*) as total_docs,
                COALESCE(SUM(visitas),0) as total_visitas,
                COALESCE(SUM((SELECT COUNT(*) FROM likes WHERE pagina_id = p.id)),0) as total_likes,
                SUM(CASE WHEN estado = 'borrador' THEN 1 ELSE 0 END) as total_borradores
             FROM paginas p WHERE $where";
$stmtStats = $pdo->prepare($sqlStats);
$stmtStats->execute($params);
$stats = $stmtStats->fetch(PDO::FETCH_ASSOC);

$total_paginas_global = $stats['total_docs']; // Para la paginación
$total_hojas = ceil($total_paginas_global / $registros_por_pagina);

// =========================================================
// DATOS PARA GRÁFICOS (Separados de la tabla)
// =========================================================

// 1. Datos Barras: Top 6 artículos por visitas (Siempre muestra los mejores, no solo los de la página actual)
$sqlTop = "SELECT titulo, visitas, (SELECT COUNT(*) FROM likes WHERE pagina_id = p.id) as total_likes 
           FROM paginas p WHERE $where ORDER BY visitas DESC LIMIT 6";
$stmtTop = $pdo->prepare($sqlTop);
$stmtTop->execute($params);
$topPosts = $stmtTop->fetchAll();
// Preparar datos para el gráfico luego se pasara a js
$labels_paginas = []; $data_visitas = []; $data_likes = [];
foreach($topPosts as $p) {
    $labels_paginas[] = strlen($p->titulo) > 12 ? substr($p->titulo, 0, 12) . '...' : $p->titulo;
    $data_visitas[] = $p->visitas;
    $data_likes[] = $p->total_likes;
}

// 2. Datos Donut: Conteo por categorías
$sqlCat = "SELECT c.nombre, COUNT(*) as cantidad 
           FROM paginas p 
           LEFT JOIN categorias c ON p.categoria_id = c.id 
           WHERE $where 
           GROUP BY c.id, c.nombre";//agrupamos para contar post de cada categoría
$stmtCat = $pdo->prepare($sqlCat);
$stmtCat->execute($params);
$cats = $stmtCat->fetchAll();

$labels_cats = []; $data_cats = [];
foreach($cats as $c) {
    $labels_cats[] = $c->nombre ?? 'Sin Categoría';
    $data_cats[] = $c->cantidad;
}

// =========================================================
// TABLA PAGINADA (Solo carga 10 registros)
// =========================================================
if ($soy_admin) {
    // une con usuarios para mostrar autor 
    $sqlTabla = "SELECT p.*, c.nombre as nombre_cat, u.username as autor,
            (SELECT COUNT(*) FROM likes WHERE pagina_id = p.id) as total_likes 
            FROM paginas p 
            LEFT JOIN categorias c ON p.categoria_id = c.id
            LEFT JOIN usuarios u ON p.user_id = u.id
            ORDER BY p.es_inicio DESC, p.fecha_creacion DESC
            LIMIT :inicio, :limite";
} else {
    //uusario ve solo lo sus post
    $sqlTabla = "SELECT p.*, c.nombre as nombre_cat, 
            (SELECT COUNT(*) FROM likes WHERE pagina_id = p.id) as total_likes 
            FROM paginas p 
            LEFT JOIN categorias c ON p.categoria_id = c.id
            WHERE p.user_id = :uid 
            ORDER BY p.es_inicio DESC, p.fecha_creacion DESC
            LIMIT :inicio, :limite";
}

$stmtTabla = $pdo->prepare($sqlTabla);
if (!$soy_admin) $stmtTabla->bindValue(':uid', $user_id);
// Vincular parámetros de paginación esto permite cargar menos datos en cada carga 
$stmtTabla->bindValue(':inicio', (int)$inicio, PDO::PARAM_INT);
$stmtTabla->bindValue(':limite', (int)$registros_por_pagina, PDO::PARAM_INT);
$stmtTabla->execute();
$paginas_tabla = $stmtTabla->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-0">
            <?php if($soy_admin): ?>
                <span class="badge bg-danger rounded-pill fs-6 align-middle me-2 shadow-sm">ADMIN</span> Panel Global
            <?php else: ?>
                Gestión de Contenido
            <?php endif; ?>
        </h2>
        <p class="text-muted mb-0">
            <?= $soy_admin ? 'Gestionando todo el contenido.' : 'Tus estadísticas y publicaciones.' ?>
        </p>
    </div>
    
    <?php if($soy_admin): ?>
        <a href="usuarios.php" class="btn btn-dark rounded-pill px-4 shadow-sm hover-scale">
            <i class="bi bi-people-fill me-2"></i> Usuarios
        </a>
    <?php endif; ?>
</div>

<div class="row mb-4">
    <div class="col-md-3"><div class="card border-0 shadow-sm h-100"><div class="card-body d-flex align-items-center"><div class="bg-primary bg-opacity-10 p-3 rounded-circle me-3 text-primary"><i class="bi bi-file-earmark-text fs-4"></i></div><div><h3 class="fw-bold mb-0"><?= $stats['total_docs'] ?></h3><small class="text-muted">Páginas</small></div></div></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm h-100"><div class="card-body d-flex align-items-center"><div class="bg-success bg-opacity-10 p-3 rounded-circle me-3 text-success"><i class="bi bi-eye fs-4"></i></div><div><h3 class="fw-bold mb-0"><?= $stats['total_visitas'] ?></h3><small class="text-muted">Visitas</small></div></div></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm h-100"><div class="card-body d-flex align-items-center"><div class="bg-danger bg-opacity-10 p-3 rounded-circle me-3 text-danger"><i class="bi bi-heart fs-4"></i></div><div><h3 class="fw-bold mb-0"><?= $stats['total_likes'] ?></h3><small class="text-muted">Likes</small></div></div></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm h-100"><div class="card-body d-flex align-items-center"><div class="bg-warning bg-opacity-10 p-3 rounded-circle me-3 text-warning"><i class="bi bi-pencil fs-4"></i></div><div><h3 class="fw-bold mb-0"><?= $stats['total_borradores'] ?></h3><small class="text-muted">Borradores</small></div></div></div></div>
</div>

<div class="row mb-5">
    <div class="col-lg-8 mb-4 mb-lg-0">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent border-0 pt-4 ps-4 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-body">Engagement (Top Artículos)</h5>
            </div>
            <div class="card-body">
                <canvas id="graficoBarras" style="max-height: 280px;"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent border-0 pt-4 ps-4">
                <h5 class="fw-bold mb-0 text-body">Temáticas</h5>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center position-relative">
                <div style="width: 220px; height: 220px;">
                    <canvas id="graficoDonut"></canvas>
                </div>
                <?php if(empty($labels_cats)): ?>
                    <p class="text-muted small position-absolute">Sin datos</p>
                <?php endif; ?>
            </div>
            <div class="card-footer bg-transparent border-0 text-center pb-4">
                <a href="crear.php" class="btn btn-sm btn-outline-primary rounded-pill px-4 shadow-sm">
                    <i class="bi bi-plus-lg"></i> Crear Nueva Página
                </a>
            </div>
        </div>
    </div>
</div>

<?php if(count($paginas_tabla) > 0): ?>
    <div class="card border-0 shadow rounded-4 overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="py-3 ps-4 text-secondary text-uppercase small" style="width: 5%;">Destacado</th>
                        <?php if($soy_admin): ?><th class="py-3 text-secondary text-uppercase small">Autor</th><?php endif; ?>
                        <th class="py-3 text-secondary text-uppercase small" style="width: 30%;">Título / Estado</th>
                        <th class="py-3 text-secondary text-uppercase small">Categoría</th>
                        <th class="py-3 text-secondary text-uppercase small text-center">Métricas</th>
                        <th class="py-3 text-secondary text-uppercase small">Fecha</th>
                        <th class="py-3 text-end pe-4 text-secondary text-uppercase small">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white">
                    <?php foreach($paginas_tabla as $pag): ?>
                    <tr class="<?= $pag->es_inicio ? 'bg-warning bg-opacity-10' : '' ?>">
                        
                        <td class="ps-4 text-center">
                            <?php if($pag->estado == 'publicado'): ?>
                                <form action="fijar_inicio.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <input type="hidden" name="id" value="<?= $pag->id ?>">
                                    <button type="submit" class="btn p-0 border-0 bg-transparent text-<?= $pag->es_inicio ? 'warning' : 'secondary opacity-25' ?> fs-4 btn-star-hover" title="<?= $pag->es_inicio ? 'Quitar Portada' : 'Fijar Portada' ?>">
                                        <i class="bi bi-star<?= $pag->es_inicio ? '-fill' : '' ?>"></i>
                                    </button>
                                </form>
                            <?php else: ?>
                                <i class="bi bi-lock text-muted opacity-25"></i>
                            <?php endif; ?>
                        </td>

                        <?php if($soy_admin): ?>
                            <td><span class="badge bg-primary bg-opacity-10 text-primary fw-normal"><i class="bi bi-person-fill"></i> <?= htmlspecialchars($pag->autor ?? 'N/A') ?></span></td>
                        <?php endif; ?>

                        <td>
                            <div class="d-flex flex-column">
                                <span class="fw-bold text-dark mb-1"><?= htmlspecialchars($pag->titulo) ?></span>
                                <small class="<?= $pag->estado == 'publicado' ? 'text-success' : 'text-muted' ?>">● <?= ucfirst($pag->estado) ?></small>
                            </div>
                        </td>

                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($pag->nombre_cat ?? 'General') ?></span></td>
                        <td class="text-center text-muted"><i class="bi bi-eye"></i> <?= $pag->visitas ?> | <i class="bi bi-heart text-danger"></i> <?= $pag->total_likes ?></td>
                        <td class="text-muted small"><?= date('d/m/y', strtotime($pag->fecha_creacion)) ?></td>
                        
                        <td class="text-end pe-4">
                            <div class="d-inline-flex gap-1">
                                <a href="index.php?ruta=<?= $pag->slug ?>" target="_blank" class="btn btn-sm btn-light rounded-circle" title="Ver"><i class="bi bi-arrow-up-right"></i></a>
                                <a href="editar.php?id=<?= $pag->id ?>" class="btn btn-sm btn-light rounded-circle" title="Editar"><i class="bi bi-pencil"></i></a>
                                <form action="borrar.php" method="POST" style="display:inline;" onsubmit="return confirm('¿Borrar definitivamente?');">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <input type="hidden" name="id" value="<?= $pag->id ?>">
                                    <button type="submit" class="btn btn-sm btn-light text-danger rounded-circle" title="Borrar"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if($total_hojas > 1): ?>
    <div class="d-flex justify-content-center mb-5">
        <nav aria-label="Navegación de páginas">
            <ul class="pagination pagination-sm shadow-sm">
                
                <li class="page-item <?= ($pagina_actual <= 1) ? 'disabled' : '' ?>">
                    <a class="page-link rounded-start-pill border-0" href="?pag=<?= $pagina_actual - 1 ?>">
                        <i class="bi bi-chevron-left"></i> Anterior
                    </a>
                </li>

                <?php for($i=1; $i<=$total_hojas; $i++): ?>
                    <li class="page-item <?= ($i == $pagina_actual) ? 'active' : '' ?>">
                        <a class="page-link border-0 <?= ($i == $pagina_actual) ? 'bg-primary text-white' : '' ?>" href="?pag=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>

                <li class="page-item <?= ($pagina_actual >= $total_hojas) ? 'disabled' : '' ?>">
                    <a class="page-link rounded-end-pill border-0" href="?pag=<?= $pagina_actual + 1 ?>">
                        Siguiente <i class="bi bi-chevron-right"></i>
                    </a>
                </li>

            </ul>
        </nav>
    </div>
    <?php endif; ?>

<?php else: ?>
    <div class="text-center py-5 bg-white rounded-4 shadow-sm">
        <div class="bg-light d-inline-block p-4 rounded-circle mb-3"><i class="bi bi-journal-plus text-muted" style="font-size: 3rem;"></i></div>
        <h4 class="fw-bold text-dark">Aún no has escrito nada</h4>
        <p class="text-muted mb-4">Comparte tus ideas con el mundo creando tu primera página.</p>
        <a href="crear.php" class="btn btn-primary rounded-pill px-4">Comenzar a escribir</a>
    </div>
<?php endif; ?>

<?php include 'footer.php'; ?>

<script>
    // Convertimos los arrays PHP a formato JSON para JavaScript
    const labels = <?= json_encode($labels_paginas) ?>;
    const dataVisitas = <?= json_encode($data_visitas) ?>;
    const dataLikes = <?= json_encode($data_likes) ?>;
    const catLabels = <?= json_encode($labels_cats) ?>;
    const catData = <?= json_encode($data_cats) ?>;
// Configuración Gráfico de Barras
    const ctxBar = document.getElementById('graficoBarras');
    if (ctxBar && labels.length > 0) {
        new Chart(ctxBar, {
            type: 'bar',
            data: { 
                labels: labels, 
                datasets: [
                    { label: 'Visitas', data: dataVisitas, backgroundColor: 'rgba(13, 110, 253, 0.6)', borderRadius: 4 }, 
                    { label: 'Likes', data: dataLikes, backgroundColor: 'rgba(220, 53, 69, 0.6)', borderRadius: 4 }
                ] 
            },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true }, x: { grid: { display: false } } } }
        });
    }
// configuración Gráfico Donut
    const ctxDonut = document.getElementById('graficoDonut');
    if (ctxDonut && catLabels.length > 0) {
        new Chart(ctxDonut, {
            type: 'doughnut',
            data: { 
                labels: catLabels, 
                datasets: [{ 
                    data: catData, 
                    backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b'], 
                    hoverOffset: 4 
                }] 
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } } } }
        });
    }
</script>
<style>
    .btn-star-hover:hover { color: #ffc107 !important; opacity: 1 !important; transform: scale(1.1); transition: 0.2s; cursor: pointer; }
    .hover-scale:hover { transform: scale(1.05); transition: 0.2s; }
</style>