<?php
/**
 * Test de conexión a la base de datos
 * Acceder via navegador: http://localhost/test_connection.php
 * Eliminar después de verificar.
 */

require_once __DIR__ . '/config/db.php';

echo "<h1>Test de Conexión - Bienes PLANDES</h1>";

try {
    $conn = getDBConnection();
    echo "<p style='color:green;'>✅ Conexión exitosa</p>";
    echo "<p>Servidor: " . $conn->host_info . "</p>";
    echo "<p>Versión MySQL: " . $conn->server_version . "</p>";

    // Verificar tablas
    $result = $conn->query("SHOW TABLES");
    echo "<h2>Tablas en la base de datos:</h2><ul>";
    while ($row = $result->fetch_array()) {
        echo "<li>" . $row[0] . "</li>";
    }
    echo "</ul>";

    $conn->close();
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Error: " . $e->getMessage() . "</p>";
}
