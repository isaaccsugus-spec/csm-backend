<?php
// Recibimos el ID de la noticia
$id = $_GET['id'] ?? 0;

// Construimos el enlace interno de la App
$appLink = "csm://noticia?id=" . $id;
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Abriendo App CSM...</title>
    <style>
        body { font-family: sans-serif; text-align: center; padding: 50px; }
        .btn { 
            background: #2196F3; color: white; padding: 15px 30px; 
            text-decoration: none; border-radius: 5px; font-size: 18px; 
            display: inline-block; margin-top: 20px;
        }
    </style>
</head>
<body>
    <h3>Abriendo la noticia en la App...</h3>
    
    <p>Si no se abre automáticamente, pulsa el botón:</p>
    
    <a href="<?php echo $appLink; ?>" class="btn">Abrir en App CSM</a>

    <script>
        // Intentar abrir la app automáticamente nada más entrar
        setTimeout(function() {
            window.location.href = "<?php echo $appLink; ?>";
        }, 500);
    </script>
</body>
</html>