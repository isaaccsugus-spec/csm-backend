<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
// MODO PÚBLICO O PRIVADO
$modo_publico = isset($es_publico) && $es_publico === true;

// LÓGICA: Notificaciones y Avatar
$num_mensajes_nuevos = 0;
$mi_avatar_nav = null;
$categorias_menu = []; 
// verficamos que $pdo esté definido
if (isset($pdo)) {
    // 1. Cargar Categorías
    try {
        $categorias_menu = $pdo->query("SELECT * FROM categorias")->fetchAll();
    } catch (Exception $e) { }

    // 2. Si hay usuario, cargamos sus datos
    if (isset($_SESSION['user_id'])) {
        // Contar mensajes nuevos
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM mensajes WHERE destinatario_id = :yo AND leido = 0");
        $stmt->execute([':yo' => $_SESSION['user_id']]);
        $num_mensajes_nuevos = $stmt->fetchColumn();
        // Cargar avatar del usuario
        $stmtAv = $pdo->prepare("SELECT avatar FROM usuarios WHERE id = :id");
        $stmtAv->execute([':id' => $_SESSION['user_id']]);
        $mi_avatar_nav = $stmtAv->fetchColumn();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestor de Contenidos</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.0/dist/zephyr/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI,Helvetica+Neue,Helvetica,Arial,sans-serif&display=swap" rel="stylesheet">

    <?php if (!$modo_publico): ?>
        <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    <?php endif; ?>
    
    <style>
        /* --- VARIABLES GLOBALES --- */
        :root {
            --wa-bg: #efeae2; /* Beige Fondo */
            --wa-header: #f0f2f5;
            --wa-mine: #d9fdd3; /* Verde Burbuja */
            --wa-other: #ffffff;
            --wa-border: #e9edef;
            --font-main: 'Segoe UI', 'Helvetica Neue', Helvetica, Arial, sans-serif;
        }

        body { 
            font-family: var(--font-main);
            background-color: #f0f2f5; 
            transition: background 0.3s, color 0.3s; 
        }
        
        .contenido-web img { max-width: 100%; height: auto; }
        .nav-avatar { width: 32px; height: 32px; object-fit: cover; border-radius: 50%; border: 2px solid #fff; margin-right: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }

        /* --- ESTILOS CHAT (WHATSAPP WEB) --- */
        .chat-container { 
            height: 80vh; 
            background: #fff; 
            border-radius: 0; 
            overflow: hidden; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
            display: flex; 
            border: 1px solid #d1d7db;
        }
        
        /* Barra Lateral */
        .chat-sidebar { 
            width: 350px; 
            background: #fff; 
            border-right: 1px solid var(--wa-border); 
            overflow-y: auto; 
            display: flex;
            flex-direction: column;
        }
        
        /* Área Principal con Fondo Pattern */
        .chat-main { 
            flex: 1; 
            display: flex; 
            flex-direction: column; 
            background-color: var(--wa-bg);
            background-image: url("https://user-images.githubusercontent.com/15075759/28719144-86dc0f70-73b1-11e7-911d-60d70fcded21.png");
            background-repeat: repeat;
            background-size: 400px;
            position: relative;
        } 
        
        /* Cabecera del Chat */
        .chat-header { 
            padding: 10px 16px; 
            background: var(--wa-header); 
            border-bottom: 1px solid var(--wa-border); 
            display: flex; 
            align-items: center; 
            height: 60px;
            flex-shrink: 0;
        }
        
        /* Lista de Mensajes */
        .chat-messages { 
            flex: 1; 
            padding: 20px 5%; 
            overflow-y: auto; 
            display: flex; 
            flex-direction: column; 
            gap: 2px; 
        }
        

    .chat-input-area { 
    padding: 10px 16px; 
    background: var(--wa-header); 
    border-top: 1px solid var(--wa-border); 
    min-height: 62px;
    display: flex !important;    
    align-items: center;            
}

.chat-input-area form {
    flex: 1 !important;             
    display: flex !important;       
    margin: 0 10px;
}

.chat-input-area input {
    flex: 1 !important;             
    width: 100% !important;         
    border: none !important;        
    outline: none !important;      
    box-shadow: none !important;    
    padding: 12px 20px; 
    border-radius: 25px;            
    background-color: #ffffff;
    font-size: 15px;
}

/* Ajuste para el modo oscuro */
body.dark-mode .chat-input-area input {
    background-color: #2a3942 !important;
    color: #d1d7db !important;
}
        /* Contactos */
        .contact-item { 
            padding: 12px 15px; 
            cursor: pointer; 
            border-bottom: 1px solid var(--wa-border); 
            transition: background 0.2s; 
            display: flex;
            align-items: center;
            height: 72px;
        }
        .contact-item:hover { background: #f5f6f6; }
        .contact-item.active { background: #e9edef; }

        /* Burbujas de Mensaje */
        .message { 
            max-width: 65%; 
            padding: 6px 7px 8px 9px; 
            border-radius: 7.5px; 
            position: relative; 
            font-size: 14.2px; 
            line-height: 19px; 
            box-shadow: 0 1px 0.5px rgba(11,20,26,.13);
            margin-bottom: 4px;
        }
        
        .message-mine { 
            align-self: flex-end; 
            background: var(--wa-mine); 
            color: #111; 
            border-top-right-radius: 0; 
        }
        
        .message-other { 
            align-self: flex-start; 
            background: var(--wa-other); 
            color: #111; 
            border-top-left-radius: 0; 
        }
        
        /* Hora del mensaje */
        .msg-time { 
            float: right; 
            margin-left: 7px; 
            margin-top: 2px; 
            font-size: 11px; 
            color: rgba(17, 27, 33, 0.5); 
            display: flex; 
            align-items: center; 
            height: 15px;
        }

        /* --- MODO OSCURO (REPLICA WHATSAPP DARK) --- */
        body.dark-mode { 
            background-color: #111b21 !important; 
            color: #e9edef; 
            --wa-bg: #0b141a;
            --wa-header: #202c33;
            --wa-mine: #005c4b; /* Verde oscuro */
            --wa-other: #202c33; /* Gris oscuro */
            --wa-border: #2f3b43;
        }
        
        body.dark-mode .navbar { background-color: #202c33 !important; border-bottom: 1px solid #2f3b43; }
        body.dark-mode .navbar-brand, body.dark-mode .nav-link { color: #aebac1 !important; }
        
        body.dark-mode .card { background-color: #202c33 !important; color: #e9edef; border-color: #2f3b43; }
        body.dark-mode .bg-light { background-color: #202c33 !important; color: #e9edef !important; }
        body.dark-mode .bg-white { background-color: #111b21 !important; color: #e9edef !important; }
        
        /* Chat Dark */
        body.dark-mode .chat-container { background-color: #111b21; border-color: #2f3b43; }
        body.dark-mode .chat-sidebar { background-color: #111b21; border-color: #2f3b43; }
        body.dark-mode .chat-header { background-color: #202c33; border-color: #2f3b43; color: #e9edef; }
        body.dark-mode .chat-input-area { background-color: #202c33; border-color: #2f3b43; }
        body.dark-mode .chat-input-area input { background-color: #202c33; border-color: #2f3b43; }
        body.dark-mode .contact-item { border-color: #2f3b43; color: #e9edef; }
        body.dark-mode .contact-item:hover { background-color: #202c33; }
        body.dark-mode .contact-item.active { background-color: #2a3942; }
        
        body.dark-mode .message-mine { background-color: #005c4b; color: #e9edef; }
        body.dark-mode .message-other { background-color: #202c33; color: #e9edef; }
        body.dark-mode .msg-time { color: rgba(255,255,255,0.6); }
        
        body.dark-mode input, body.dark-mode textarea { 
            background-color: #2a3942 !important; 
            border: none; 
            color: #d1d7db !important; 
        }
        
        body.dark-mode .dropdown-menu { background-color: #2a3942; border-color: #2f3b43; }
        body.dark-mode .dropdown-item { color: #d1d7db; }
        body.dark-mode .dropdown-item:hover { background-color: #111b21; }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg <?= $modo_publico ? 'navbar-light bg-light shadow-sm' : 'navbar-dark bg-primary' ?> mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
        <?= $modo_publico ? 'MI WEB' : 'CMS Tarea 8' ?>
    </a>
    
    <button class="btn btn-sm btn-outline-secondary rounded-circle ms-2 border-0" id="darkModeToggle" title="Cambiar Tema">
        <i class="bi bi-moon-stars-fill" id="iconMode"></i>
    </button>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto ms-3">
        <?php if ($modo_publico): ?>
            <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
            <li class="nav-item"><a class="nav-link" href="index.php?ver=blog">Blog</a></li>
            
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">Categorías</a>
                <ul class="dropdown-menu border-0 shadow">
                    <?php foreach($categorias_menu as $cat): ?>
                        <li><a class="dropdown-item" href="index.php?ver=blog&cat=<?= $cat->id ?>"><?= htmlspecialchars($cat->nombre) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </li>

        <?php else: ?>
            <?php if(isset($_SESSION['user_id'])): ?>
                <li class="nav-item"><a class="nav-link text-warning fw-bold" href="index.php" target="_blank">Ver Web</a></li>
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Panel</a></li>
                
                <li class="nav-item position-relative">
                    <a class="nav-link" href="buzon.php">
                        Mensajes
                        <?php if($num_mensajes_nuevos > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem; top: 8px !important;">
                                <?= $num_mensajes_nuevos ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>

                <li class="nav-item"><a class="nav-link" href="crear.php">Nueva</a></li>
            <?php endif; ?>
        <?php endif; ?>
      </ul>

      <?php if ($modo_publico): ?>
        
        <form class="d-flex" action="index.php" method="GET">
            <?php if(isset($_GET['cat'])): ?>
                <input type="hidden" name="cat" value="<?= htmlspecialchars($_GET['cat']) ?>">
            <?php endif; ?>
            <input class="form-control rounded-pill me-2" type="search" name="busqueda" placeholder="Buscar..." required style="padding-left:15px; font-size: 0.9rem;">
        </form>

        <div class="ms-2 d-flex align-items-center">
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php" class="text-decoration-none d-flex align-items-center text-muted" title="Ir al Panel">
                    <?php if($mi_avatar_nav && file_exists(__DIR__ . "/uploads/".$mi_avatar_nav)): ?>
                        <img src="uploads/<?= $mi_avatar_nav ?>" class="nav-avatar">
                    <?php else: ?>
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold shadow-sm me-2" style="width:32px; height:32px; font-size: 0.8rem;">
                            <?= strtoupper(substr($_SESSION['username'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <span class="d-none d-md-inline small fw-bold"><?= htmlspecialchars($_SESSION['username']) ?></span>
                </a>
            <?php else: ?>
                <a class="btn btn-sm btn-outline-primary rounded-pill me-2 fw-bold" href="login.php">Entrar</a>
                <a class="btn btn-sm btn-primary rounded-pill fw-bold" href="registro.php">Registro</a>
            <?php endif; ?>
        </div>

      <?php else: ?>
          <ul class="navbar-nav align-items-center">
            <?php if(isset($_SESSION['user_id'])): ?>
                <li class="nav-item d-flex align-items-center me-3">
                    <a href="perfil.php" class="text-white text-decoration-none d-flex align-items-center gap-2">
                        <?php if($mi_avatar_nav && file_exists(__DIR__ . "/uploads/".$mi_avatar_nav)): ?>
                            <img src="uploads/<?= $mi_avatar_nav ?>" class="nav-avatar">
                        <?php else: ?>
                            <i class="bi bi-person-circle fs-5"></i>
                        <?php endif; ?>
                        <?= htmlspecialchars($_SESSION['username']) ?>
                    </a>
                </li>
                <li class="nav-item"><a class="nav-link btn btn-danger btn-sm text-white px-3 shadow-sm rounded-pill" href="logout.php">Salir</a></li>
            <?php else: ?>
                <li class="nav-item"><a class="nav-link" href="login.php">Entrar</a></li>
                <li class="nav-item"><a class="nav-link" href="registro.php">Registrarse</a></li>
            <?php endif; ?>
          </ul>
      <?php endif; ?>

    </div>
  </div>
</nav>

<div style="height: 20px;"></div>

<div class="container py-4">
    <?php if(isset($_SESSION['flash'])): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 rounded-3 mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> <?= $_SESSION['flash'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>