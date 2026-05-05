<?php
session_start();


//detruir todas las variables de sesion
$_SESSION = array();

//destruir la sesion
session_destroy();

//redirigir al login
header("Location: login_bienes.php");
exit();
?>