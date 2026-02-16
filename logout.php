<?php
session_start();
//destrucción de la sesión para cerrar sesión
session_destroy();
header("Location: index.php");
exit;
?>