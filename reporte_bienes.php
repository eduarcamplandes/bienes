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

// Variable para controlar si se debe generar el archivo Excel
$exportar_excel = false;

// Variable para almacenar el estado a exportar
$estado_exportar = '';

// Verificar si se solicitó exportar a Excel mediante parámetro GET 'exportar'
// El usuario hace click en los enlaces que pasan el estado como parámetro
if (isset($_GET['exportar']) && !empty($_GET['exportar'])) {
    // Obtener el estado solicitado y limpiar espacios en blanco
    $estado_exportar = trim($_GET['exportar']);
    
    // Whitelist de estados permitidos para evitar inyección SQL o errores
    // Los valores deben coincidir con los de la base de datos (ver SQL: operativo, deteriorado, desuso)
    $estados_permitidos = array('operativo', 'deteriorado', 'desuso');
    
    // Verificar si el estado solicitado es válido (comparación case-insensitive)
    if (in_array(strtolower($estado_exportar), $estados_permitidos)) {
        $exportar_excel = true;
    }
}

// Si se solicitó exportar a Excel, generar el archivo y detener la ejecución
if ($exportar_excel) {
    // Preparar la consulta SQL con el estado filtrado
    // Usamos LOWER() para asegurar compatibilidad entre mayúsculas/minúsculas
    // ORDER BY para mostrar los bienes ordenados por código
    $sql_export = "SELECT * FROM bienes 
                   WHERE LOWER(estado_actual) = '" . strtolower($estado_exportar) . "' 
                   ORDER BY codigo_bien ASC";
    
    // Ejecutar la consulta
    $resultado_export = $conn->query($sql_export);
    
    // Verificar si la consulta fue exitosa
    if ($resultado_export && $resultado_export->num_rows > 0) {
        // ========================================================================
        // CABECERAS HTTP PARA DESCARGA DE EXCEL
        // ========================================================================
        
        // Establecer el tipo de contenido como Excel
        // application/vnd.ms-excel permite que el navegador trate el HTML como Excel
        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        
        // Forzar la descarga del archivo con nombre específico
        // El nombre incluye el estado para identificar el contenido
        header("Content-Disposition: attachment; filename=reporte_bienes_" . $estado_exportar . ".xls");
        
        // Desactivar caché para asegurar que siempre se descargue el archivo actualizado
        header("Pragma: no-cache");
        header("Expires: 0");
        
        // ========================================================================
        // ESTRUCTURA HTML COMPATIBLE CON EXCEL
        // ========================================================================
        
        // Iniciar documento HTML con namespaces de Office
        // Esto mejora la compatibilidad con Microsoft Excel
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" ';
        echo 'xmlns:x="urn:schemas-microsoft-com:office:excel" ';
        echo 'xmlns="http://www.w3.org/TR/REC-html40">';
        
        // Encabezado del documento con meta charset para caracteres especiales
        echo '<head>';
        echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
        echo '<meta charset="UTF-8">';
        echo '</head>';
        echo '<body>';
        
        // Título del reporte dentro del Excel
        echo '<h1 style="text-align:center; color:#003399;">REPORTE DE BIENES - ' . strtoupper($estado_exportar) . '</h1>';
        echo '<p style="text-align:center;">Fecha de generación: ' . date('d/m/Y H:i:s') . '</p>';
        echo '<br>';
        
        // Iniciar tabla con bordes para mejor visualización en Excel
        echo '<table border="1" style="border-collapse: collapse; width: 100%;">';
        
        // Encabezados de la tabla (columnas del reporte)
        echo '<tr style="background-color:#337ab7; color:white;">';
        echo '<th>N°</th>';
        echo '<th>Código</th>';
        echo '<th>Descripción</th>';
        echo '<th>Marca</th>';
        echo '<th>Modelo</th>';
        echo '<th>Serial</th>';
        echo '<th>Ubicación (Departamento)</th>';
        echo '<th>Fecha de Adquisición</th>';
        echo '<th>Estado</th>';
        echo '<th>% Deterioro</th>';
        echo '<th>Detalle Deterioro</th>';
        echo '</tr>';
        
        // ========================================================================
        // ITERAR SOBRE LOS RESULTADOS Y LLENAR LA TABLA
        // ========================================================================
        
        // Contador para numerar las filas
        $contador = 1;
        
        // Iterar sobre cada registro de la consulta
        while ($row = $resultado_export->fetch_assoc()) {
            echo '<tr>';
            
            // Número de fila
            echo '<td style="text-align:center;">' . $contador++ . '</td>';
            
            // Código del bien (usar operador ternario compatible con PHP 5.6)
            echo '<td style="text-align:center;">' . (isset($row['codigo_bien']) ? $row['codigo_bien'] : 'N/A') . '</td>';
            
            // Descripción del bien
            echo '<td style="text-align:center;">' . (isset($row['descripcion']) ? $row['descripcion'] : 'N/A') . '</td>';
            
            // Marca del bien
            echo '<td style="text-align:center;">' . (isset($row['marca']) ? $row['marca'] : 'N/A') . '</td>';
            
            // Modelo del bien
            echo '<td style="text-align:center;">' . (isset($row['modelo']) ? $row['modelo'] : 'N/A') . '</td>';
            
            // Serial de fabricación
            echo '<td style="text-align:center;">' . (isset($row['serial_fab']) ? $row['serial_fab'] : 'N/A') . '</td>';
            
            // Departamento/Ubicación
            echo '<td style="text-align:center;">' . (isset($row['departamento']) ? $row['departamento'] : 'N/A') . '</td>';
            
            // Fecha de adquisición
            echo '<td style="text-align:center;">' . (isset($row['fecha_ad']) ? $row['fecha_ad'] : 'N/A') . '</td>';
            
            // Estado actual del bien
            echo '<td style="text-align:center;">' . (isset($row['estado_actual']) ? $row['estado_actual'] : 'N/A') . '</td>';
            
            // Porcentaje de deterioro
            echo '<td style="text-align:center;">' . (isset($row['porcentaje_deterioro']) ? $row['porcentaje_deterioro'] : '0') . '%</td>';
            
            // Detalle del deterioro (si existe)
            echo '<td style="text-align:center;">' . (isset($row['detalle_deterioro']) ? $row['detalle_deterioro'] : '') . '</td>';
            
            echo '</tr>';
        }
        
        // Cerrar tabla
        echo '</table>';
        
        // Pie de página del reporte
        echo '<br>';
        echo '<p style="text-align:center; font-size:12px;">Total de bienes: ' . $resultado_export->num_rows . '</p>';
        echo '<p style="text-align:center; font-size:12px;">Sistema de Inventario de Bienes - PLANDES</p>';
        
        // Cerrar documento HTML
        echo '</body>';
        echo '</html>';
        
        // Limpiar buffer y enviar salida al navegador
        ob_end_flush();
        
        // Cerrar conexión a la base de datos
        $conn->close();
        
        // Detener ejecución para no mostrar el resto de la página HTML
        exit();
    } else {
        // Si no hay datos, mostrar mensaje y redirigir al reporte
        echo "<script>";
        echo "alert('No hay bienes registrados con estado: " . $estado_exportar . "');";
        echo "window.location.href='reporte_bienes.php';";
        echo "</script>";
    }
}

// ============================================================================
// FIN LÓGICA DE EXPORTACIÓN A EXCEL
// ============================================================================

// ============================================================================
// LÓGICA DE VISUALIZACIÓN EN PANTALLA (OPCIONAL)
// ============================================================================

// Variable para almacenar los resultados de la consulta (para vista previa)
$resultados = [];

// Variable para almacenar el estado seleccionado para vista previa
$estado_seleccionado = '';

// Variable para mensajes al usuario
$mensaje = '';

// Verificar si se solicitó filtrar por estado mediante parámetro GET 'estado'
// Esto permite ver los resultados en pantalla antes de exportar
if (isset($_GET['estado']) && !empty($_GET['estado'])) {
    // Obtener el estado solicitado y limpiar espacios en blanco
    $estado_seleccionado = trim($_GET['estado']);
    
    // Whitelist de estados permitidos
    $estados_permitidos = array('operativo', 'deteriorado', 'desuso');
    
    // Verificar si el estado solicitado es válido
    if (in_array(strtolower($estado_seleccionado), $estados_permitidos)) {
        // Preparar la consulta SQL con el estado filtrado
        $sql_busqueda = "SELECT * FROM bienes 
                        WHERE LOWER(estado_actual) = '" . strtolower($estado_seleccionado) . "' 
                        ORDER BY codigo_bien ASC";
        
        // Ejecutar la consulta
        $resultado = $conn->query($sql_busqueda);
        
        // Verificar si la consulta fue exitosa y hay resultados
        if ($resultado && $resultado->num_rows > 0) {
            // Iterar sobre los resultados y almacenarlos en el array
            while ($row = $resultado->fetch_assoc()) {
                $resultados[] = $row;
            }
            
            // Mensaje de éxito con el número de bienes encontrados
            $mensaje = '<div style="background-color:#d4edda; color:#155724; padding:12px; margin:15px 0; border-radius:5px; text-align:center; font-weight:bold;">
                        ✅ Se encontraron ' . $resultado->num_rows . ' bien(es) con estado: ' . strtoupper($estado_seleccionado) . '
                        </div>';
        } else {
            // Mensaje cuando no hay bienes con ese estado
            $mensaje = '<div style="background-color:#edd4bb; color:#66370e; padding:12px; margin:15px 0; border-radius:5px; text-align:center; font-weight:bold;">
                        ¡ No se encontraron bienes con estado: ' . strtoupper($estado_seleccionado) . ' !
                        </div>';
        }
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
    max-width: 900px;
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
    background-color: #28a745;
}
.btn-operativo:hover {
    background-color: #218838;
    transform: scale(1.05);
}

/* Color específico para Deteriorado (Rojo - indica problema) */
.btn-deteriorado {
    background-color: #dc3545;
}
.btn-deteriorado:hover {
    background-color: #c82333;
    transform: scale(1.05);
}

/* Color específico para Desuso (Gris - indica inactivo) */
.btn-desuso {
    background-color: #6c757d;
}
.btn-desuso:hover {
    background-color: #5a6268;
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
        window.location.href = 'reporte_bienes.php';
    }
}
</script>
</head>
<body>
<br>
<br>

<div class="container">
    <h1>REPORTE DE BIENES POR ESTADO</h1>
    
    <!-- Mostrar mensaje de resultados (si existe) -->
    <?php echo $mensaje; ?>
    
    <!-- 
       ============================================================================
       SECCIÓN DE FILTROS - 3 ENLACES PARA EXPORTAR A EXCEL
       ============================================================================
       Cada enlace llama al mismo archivo pero con un parámetro GET diferente
       El PHP al inicio detecta el parámetro 'exportar' y genera el archivo Excel
    -->
    <div class="div1">
        <h2>Seleccionar Estado para Exportar a Excel</h2>
        <p style="margin-bottom: 20px; color: #555;">
            Haga click en el estado para descargar el archivo Excel con los bienes filtrados
        </p>
        
        <!-- Enlace para Bienes Operativos (exportar = operativo) -->
        <!-- Al hacer click, se descarga directamente el archivo Excel -->
        <a href="reporte_bienes.php?exportar=operativo" class="btn-download btn-operativo">
            📥 Excel - Operativos
        </a>
        
        <!-- Enlace para Bienes Deteriorados (exportar = deteriorado) -->
        <a href="reporte_bienes.php?exportar=deteriorado" class="btn-download btn-deteriorado">
            📥 Excel - Deteriorados
        </a>
        
        <!-- Enlace para Bienes en Desuso (exportar = desuso) -->
        <a href="reporte_bienes.php?exportar=desuso" class="btn-download btn-desuso">
            📥 Excel - En Desuso
        </a>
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
        <strong>Estado Filtrado:</strong> <?php echo strtoupper(htmlspecialchars($estado_seleccionado)); ?><br>
        <strong>Total de bienes:</strong> <?php echo count($resultados); ?>
    </div>
    
    <!-- Botón para descargar Excel con los resultados mostrados -->
    <center>
        <a href="reporte_bienes.php?exportar=<?php echo htmlspecialchars($estado_seleccionado); ?>" class="btn-excel">
            📥 Descargar Excel
        </a>
        
        <!-- Botón para limpiar el filtro y volver a seleccionar -->
        <a href="reporte_bienes.php" class="btn-limpiar">
            🔄 Limpiar Filtro
        </a>
    </center>
    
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
        <a href="reporte_bienes.php?exportar=<?php echo htmlspecialchars($estado_seleccionado); ?>" class="btn-excel">
            📥 Descargar Excel
        </a>
        
        <a href="reporte_bienes.php" class="btn-limpiar">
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