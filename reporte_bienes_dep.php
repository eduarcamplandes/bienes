<?php
// ============================================================================
// INICIO DEL ARCHIVO - CONFIGURACIÓN Y SEGURIDAD
// ============================================================================

// Iniciar el buffer de salida para controlar la salida de datos
// Esto permite limpiar la salida si es necesario (ej: redirecciones o exportación)
ob_start();

// Iniciar la sesión para verificar seguridad del usuario
// Las sesiones permiten mantener el estado de autenticación del administrador
session_start();

// Verificar si el usuario ha iniciado sesión como administrador
// Si no existe la variable de sesión 'admin', redirigir al login
// Esto protege el acceso no autorizado al reporte (mismo estilo que consulta_bien.php)
if (!isset($_SESSION['admin'])) {
    ob_end_clean(); // Limpiar buffer de salida para evitar datos residuales
    header("Location:login_bienes.php"); // Redirigir a página de login
    exit(); // Detener ejecución del script inmediatamente
}

// ============================================================================
// CONFIGURACIÓN DE LA BASE DE DATOS
// ============================================================================

// Credenciales de conexión a MySQL/MariaDB
// Estas deben coincidir con la configuración del servidor Debian 8
$servername = "localhost";    // Servidor de base de datos (local)
$username = "root";           // Usuario de MySQL por defecto
$password = "123456";         // Contraseña del usuario (según configuración original)
$database = "bienes_plandes2a"; // Nombre de la base de datos (del archivo SQL)

// Crear Conexión usando mysqli (compatible con Debian 8 / PHP 5.6+)
// mysqli es la extensión recomendada para PHP 5.6 en adelante
// Reemplaza a la antigua extensión mysql que fue depreciada
$conn = new mysqli($servername, $username, $password, $database);

// Verificar conexión
// Si hay error en la conexión, mostrar mensaje y detener ejecución
if ($conn->connect_error) {
    die("Conexión Fallida: " . $conn->connect_error);
}

// ============================================================================
// LÓGICA DE EXPORTACIÓN A EXCEL
// ============================================================================

$exportar_excel = false;
$departamento_exportar = '';

if (isset($_GET['exportar']) && !empty($_GET['exportar'])) {
    $departamento_exportar = trim($_GET['exportar']);
    
    $departamentos_permitidos = array(
        'direccion general de planificacion y desarrollo', 
        'departamento organizacional (deorg)', 
        'departamento de planificacion de recursos fisicos (depref)', 
        'departamento de planificacion academica (deplaca)', 
        'departamento de planificacion economica (deplae)'
    );
    
    if (in_array(strtolower($departamento_exportar), $departamentos_permitidos)) {
        $exportar_excel = true;
    }
}

if ($exportar_excel) {
    $sql_export = "SELECT * FROM bienes WHERE LOWER(departamento) = '" . strtolower($conn->real_escape_string($departamento_exportar)) . "' ORDER BY codigo_bien ASC";
    $resultado_export = $conn->query($sql_export);
    
    if ($resultado_export && $resultado_export->num_rows > 0) {
        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=reporte_bienes_" . str_replace(' ', '_', $departamento_exportar) . ".xls");
        header("Pragma: no-cache");
        header("Expires: 0");
        
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
        echo '<h1 style="text-align:center;">REPORTE DE BIENES - ' . strtoupper($departamento_exportar) . '</h1>';
        echo '<p style="text-align:center;">Fecha de generación: ' . date('d/m/Y H:i:s') . '</p>';
        echo '<br>';
        echo '<table border="1">
                <tr style="background-color:#337ab7; color:white;">
                    <th>N°</th><th>Código</th><th>Descripción</th><th>Marca</th><th>Modelo</th><th>Serial</th><th>Ubicación</th><th>Fecha</th><th>Estado</th><th>% Det.</th>
                </tr>';
        
        $contador = 1;
        while ($row = $resultado_export->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . $contador++ . '</td>';
            echo '<td>' . (isset($row['codigo_bien']) ? $row['codigo_bien'] : 'N/A') . '</td>';
            echo '<td>' . (isset($row['descripcion']) ? $row['descripcion'] : 'N/A') . '</td>';
            echo '<td>' . (isset($row['marca']) ? $row['marca'] : 'N/A') . '</td>';
            echo '<td>' . (isset($row['modelo']) ? $row['modelo'] : 'N/A') . '</td>';
            echo '<td>' . (isset($row['serial_fab']) ? $row['serial_fab'] : 'N/A') . '</td>';
            echo '<td>' . (isset($row['departamento']) ? $row['departamento'] : 'N/A') . '</td>';
            echo '<td>' . (isset($row['fecha_ad']) ? $row['fecha_ad'] : 'N/A') . '</td>';
            echo '<td>' . (isset($row['estado_actual']) ? $row['estado_actual'] : 'N/A') . '</td>';
            echo '<td>' . (isset($row['porcentaje_deterioro']) ? $row['porcentaje_deterioro'] : '0') . '%</td>';
            echo '</tr>';
        }
        echo '</table></body></html>';
        exit(); // IMPORTANTE: No cerramos la conexión aquí para que la vista previa funcione
    } else {
        echo "<script>alert('No hay bienes para: " . $departamento_exportar . "'); window.location.href='reporte_bienes_dep.php';</script>";
        exit();
    }
}

// ============================================================================
// FIN LÓGICA DE EXPORTACIÓN A EXCEL
// ============================================================================

// ============================================================================
// LÓGICA DE VISUALIZACIÓN EN PANTALLA (OPCIONAL)
// ============================================================================

$resultados = [];
$departamento_seleccionado = '';
$mensaje = '';

// Cambiamos 'departamento' por 'ver' para diferenciar de la exportación si gustas, 
// pero mantendré tu lógica: si se pasa el parámetro por URL se muestra la tabla.
if (isset($_GET['ver']) && !empty($_GET['ver'])) {
    $departamento_seleccionado = trim($_GET['ver']);
    $sql_busqueda = "SELECT * FROM bienes WHERE LOWER(departamento) = '" . strtolower($conn->real_escape_string($departamento_seleccionado)) . "' ORDER BY codigo_bien ASC";
    $resultado = $conn->query($sql_busqueda);
    if ($resultado && $resultado->num_rows > 0) {
        while ($row = $resultado->fetch_assoc()) { $resultados[] = $row; }
        $mensaje = '<div style="background-color:#d4edda; color:#155724; padding:12px; margin:15px 0; border-radius:5px; text-align:center;">✅ Se encontraron ' . $resultado->num_rows . ' bienes.</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reporte de Bienes</title>
<style>
/* 
   ============================================================================
   ESTILOS CSS - MANTENIENDO EL ESTILO DE consulta_bien.php
   ============================================================================
*/

/* Reset básico para todos los elementos */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

/* Estilo del cuerpo de la página */
body {
    background-color: #cfe0fc;
    color: #333;
    line-height: 1.6;
    padding: 20px;
}

/* 
   Fondo con imagen y efecto blur
   Se mantiene el mismo fondo que consulta_bien.php para consistencia visual
   La imagen 'imagen_consulta1.jpg' debe estar en el mismo directorio
*/
body::before {
    content: "";
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('imagen_consulta1.jpg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    filter: blur(2px);
    z-index: -1;
}

/* Contenedor principal centrado */
.container {
    max-width: 1000px;
    margin: 0 auto;
    background-color: white;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    padding: 30px;
    background-color: rgba(211, 220, 242, 0.8);
    backdrop-filter: blur(2px);
}

/* Área de los botones de filtro */
.div1 {
    background-color: #d3dcf2;
    padding: 40px 90px 60px 90px;
    border-radius: 10px;
    background-color: rgba(211, 220, 242, 0.8);
    text-align: center;
}

/* 
   Estilos para los botones de descarga/filtrado
   Cada estado tiene un color diferente para identificación visual rápida
*/
.btn-download {
    display: inline-block;
    margin: 10px;
    width: 220px;
    padding: 15px;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.3s, background-color 0.3s;
    text-decoration: none;
    text-align: center;
}

/* Color específico para Operativo (Verde - indica buen estado) */
.btn-operativo {
    background-color: #00183e;
}
.btn-operativo:hover {
    background-color: #274e91;
    transform: scale(1.05);
}

/* Color específico para Deteriorado (Rojo - indica problema) */
.btn-deteriorado {
    background-color: #00183e;
}
.btn-deteriorado:hover {
    background-color: #274e91;
    transform: scale(1.05);
}

/* Color específico para Desuso (Gris - indica inactivo) */
.btn-desuso {
    background-color: #00183e;
}
.btn-desuso:hover {
    background-color: #274e91;
    transform: scale(1.05);
}

/* Estilos de la tabla de resultados */
table {
    width: 100%;
    border-collapse: collapse;
    border: 1px solid black;
    margin-top: 20px;
    background-color: white;
}

/* Encabezados de la tabla */
th {
    background-color: #337ab7;
    color: #d1d1d1;
    padding: 12px;
    text-align: center;
    font-size: 13px;
    position: sticky;
    top: 0;
    border: 1px solid #336ab7;
}

/* Celdas de la tabla */
td {
    padding: 12px;
    border: 1px solid #d6d4d4;
    text-align: center;
    font-size: 13px;
}

/* Efecto hover en las filas */
tbody tr:hover {
    background-color: #f5f5f5;
}

/* Títulos */
h1 {
    text-align: center;
    color: #212529;
    margin-bottom: 30px;
    font-size: 28px;
    border-bottom: 2px solid #003399;
    padding-bottom: 10px;
}

h2 {
    text-align: center;
    color: #003399;
    margin-bottom: 20px;
    font-size: 22px;
}

/* Botón de exportar a Excel */
.btn-excel {
    margin-left: 10px;
    margin-right: 10px;
    width: 200px;
    padding: 10px;
    background-color: #217346;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.5s;
    text-decoration: none;
    display: inline-block;
    text-align: center;
}
.btn-excel:hover {
    background-color: #1e6b41;
    transform: scale(1.1);
}

/* Botón Regresar (Estilo original de consulta_bien.php) */
.btn-regresar {
    margin-left: 10px;
    margin-right: 10px;
    width: 200px;
    padding: 10px;
    background-color: #fa2335;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.7s;
    text-decoration: none;
    display: inline-block;
    text-align: center;
}
.btn-regresar:hover {
    background-color: #bd1724;
    transform: scale(1.1);
}

/* Botón Limpiar Filtro */
.btn-limpiar {
    margin-left: 10px;
    margin-right: 10px;
    width: 200px;
    padding: 10px;
    background-color: #ffc107;
    color: #000;
    border: none;
    border-radius: 5px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: transform 0.5s;
    text-decoration: none;
    display: inline-block;
    text-align: center;
}
.btn-limpiar:hover {
    background-color: #e0a800;
    transform: scale(1.1);
}
.btn-ver { background-color: #007bff; display: block; margin: 5px auto; width: 100px; font-size: 10px; color: white; text-decoration: none; padding: 5px; border-radius: 3px; }

/* Responsive para móviles */
@media (max-width: 600px) {
    .container {
        padding: 15px;
    }
    .btn-download, .btn-excel, .btn-regresar, .btn-limpiar {
        width: 100%;
        margin: 5px 0;
    }
    .div1 {
        padding: 20px;
    }
    table {
        font-size: 11px;
    }
    th, td {
        padding: 8px;
    }
}
</style>

<script>
/* 
   ============================================================================
   JAVASCRIPT PARA FUNCIONALIDADES ADICIONALES
   ============================================================================
*/

// Función para confirmar cancelación de búsqueda
function confirmarCancelar() {
    if(confirm('¿Está seguro que desea limpiar el filtro?')) {
        // Redirigir a la misma página sin parámetros (limpia el filtro)
        window.location.href = 'reporte_bienes_dep.php';
    }
}
</script>
</head>
<body>
<br>
<br>

<div class="container">
    <h1>REPORTE DE BIENES POR DEPARTAMENTO</h1>
    
    <!-- Mostrar mensaje de resultados (si existe) -->
    <?php echo $mensaje; ?>
    
    <!-- 
       ============================================================================
       SECCIÓN DE FILTROS - 5 ENLACES PARA EXPORTAR A EXCEL
       ============================================================================
       El PHP al inicio detecta el parámetro 'exportar' y genera el archivo Excel
    -->
    <div class="div1">
        <h2>Seleccionar Departamento para Exportar a Excel</h2>
        <p style="margin-bottom: 20px; color: #555;">
            Haga click en el departamento para descargar el archivo Excel con los bienes filtrados
        </p>
        
        <?php 
        $depts = array(
            'direccion general de planificacion y desarrollo' => 'DIRECCION',
            'departamento organizacional (deorg)' => 'DEORG',
            'departamento de planificacion de recursos fisicos (depref)' => 'DEPREF',
            'departamento de planificacion academica (deplaca)' => 'DEPLACA',
            'departamento de planificacion economica (deplae)' => 'DEPLAE'
        );
        foreach($depts as $full => $short): ?>
            <div style="display:inline-block; margin-bottom: 10px;">
                <a href="reporte_bienes_dep.php?exportar=<?php echo urlencode($full); ?>" class="btn-download <?php echo ($short=='DIRECCION')?'btn-operativo':(($short=='DEORG')?'btn-deteriorado':'btn-desuso'); ?>">
                        📥 Excel - <?php echo $short; ?>
                    </a>
                <a href="reporte_bienes_dep.php?ver=<?php echo urlencode($full); ?>" class="btn-ver">Ver en pantalla</a>
            </div>    
        <?php endforeach; ?>    
    </div>
    
    <!-- 
       ============================================================================
       SECCIÓN DE VISTA PREVIA - TABLA CON LOS BIENES FILTRADOS
       ============================================================================
       Esta sección es opcional, permite ver los resultados en pantalla
       antes de descargar el Excel
    -->
    <?php if (!empty($resultados)): ?>
    <hr style="margin: 30px 0;">
    
    <h2 style="color: #003399;">VISTA PREVIA DE RESULTADOS</h2>
    
    <!-- Información resumen del filtro aplicado -->
    <div style="margin-bottom: 15px; background-color: white; padding: 15px; border-radius: 5px;">
        <strong>Estado Filtrado:</strong> <?php echo strtoupper(htmlspecialchars($departamento_seleccionado)); ?><br>
        <strong>Total de bienes:</strong> <?php echo count($resultados); ?>
    </div>
    
    
    <!-- 
       TABLA DE RESULTADOS (VISTA PREVIA EN PANTALLA)
       Esta tabla es solo para visualización web, no para exportación
    -->
    <table>
        <thead>
            <tr>
                <th>N°</th>
                <th>Código</th>
                <th>Descripción</th>
                <th>Marca</th>
                <th>Modelo</th>
                <th>Serial</th>
                <th>Ubicación (Departamento)</th>
                <th>Fecha de Adquisición</th>
                <th>Estado</th>
                <th>% Deterioro</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            // Contador para numerar las filas
            $contador = 1; 
            // Iterar sobre cada bien en los resultados
            foreach ($resultados as $bien): 
            ?>
            <tr>
                <td><?php echo $contador++; ?></td>
                <td><center><?php echo htmlspecialchars($bien['codigo_bien'] ?? 'N/A'); ?></center></td>
                <td><center><?php echo htmlspecialchars($bien['descripcion'] ?? 'N/A'); ?></center></td>
                <td><center><?php echo htmlspecialchars($bien['marca'] ?? 'N/A'); ?></center></td>
                <td><center><?php echo htmlspecialchars($bien['modelo'] ?? 'N/A'); ?></center></td>
                <td><center><?php echo htmlspecialchars($bien['serial_fab'] ?? 'N/A'); ?></center></td>
                <td><center><?php echo htmlspecialchars($bien['departamento'] ?? 'N/A'); ?></center></td>
                <td><center><?php echo htmlspecialchars($bien['fecha_ad'] ?? 'N/A'); ?></center></td>
                <td><center><?php echo htmlspecialchars($bien['estado_actual'] ?? 'N/A'); ?></center></td>
                <td><center><?php echo htmlspecialchars($bien['porcentaje_deterioro'] ?? '0'); ?>%</center></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- Botones adicionales después de la tabla -->
    <br>
    <center>
        <a href="reporte_bienes_dep.php?exportar=<?php echo htmlspecialchars($departamento_seleccionado); ?>" class="btn-excel">
            📥 Descargar Excel
        </a>
        
        <a href="reporte_bienes_dep.php" class="btn-limpiar">
            🔄 Limpiar Filtro
        </a>
    </center>
    
    <?php endif; ?>
    
    <!-- 
       ============================================================================
       BOTÓN VOLVER AL INICIO
       ============================================================================
       Siempre visible para regresar al menú principal del sistema
       Mantiene el estilo de consulta_bien.php
    -->
    <br>
    <center>
        <a href="home_bien.php"><button class="btn-regresar">⬅ Volver al Inicio</button></a>
    </center>
</div>

</body>
</html>

<?php
// ============================================================================
// CIERRE DEL ARCHIVO
// ============================================================================

// Cerrar la conexión a la base de datos
// Es buena práctica cerrar conexiones para liberar recursos del servidor
$conn->close();

// Limpiar el buffer de salida
// Esto asegura que no haya salida no deseada después del HTML
ob_end_flush();
?>