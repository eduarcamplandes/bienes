<?php
/**
 * PLANTILLA de configuración de Base de Datos - Bienes PLANDES
 * 
 * INSTRUCCIONES:
 * 1. Copiar este archivo: cp config/db.template.php config/db.php
 * 2. Editar config/db.php con tus credenciales reales
 * 3. Nunca subir config/db.php al repositorio (está en .gitignore)
 */

// Detectar entorno: 'production' para Aiven, omitir para local
$is_production = getenv('APP_ENV') === 'production';

if ($is_production) {
    // ===== PRODUCCIÓN - Aiven MySQL =====
    // Preferir variables de entorno; valores por defecto para referencia
    $db_host = getenv('DB_HOST') ?: 'TU_HOST.aivencloud.com';
    $db_port = getenv('DB_PORT') ?: 24038;
    $db_user = getenv('DB_USER') ?: 'avnadmin';
    $db_pass = getenv('DB_PASS') ?: 'TU_PASSWORD_AIVEN';
    $db_name = getenv('DB_NAME') ?: 'defaultdb';
    $db_ssl  = true;
} else {
    // ===== DESARROLLO LOCAL =====
    $db_host = 'localhost';
    $db_port = 3306;
    $db_user = 'root';
    $db_pass = '123456';
    $db_name = 'bienes_plandes2a';
    $db_ssl  = false;
}

function getDBConnection() {
    global $db_host, $db_port, $db_user, $db_pass, $db_name, $db_ssl;

    if ($db_ssl) {
        $conn = mysqli_init();
        $conn->ssl_set(NULL, NULL, NULL, NULL, NULL);
        $conn->real_connect($db_host, $db_user, $db_pass, $db_name, $db_port, NULL, MYSQLI_CLIENT_SSL);
    } else {
        $conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
    }

    if ($conn->connect_error) {
        die("Conexión Fallida: " . $conn->connect_error);
    }

    $conn->set_charset("utf8");
    return $conn;
}
