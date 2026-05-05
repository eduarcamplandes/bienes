<?php
// ============================================================================
// INICIO DEL ARCHIVO - CONFIGURACIÓN Y SEGURIDAD
// ============================================================================

// Iniciar el buffer de salida para controlar la salida de datos
ob_start();

// Iniciar la sesión para verificar seguridad del usuario
session_start();

// Verificar si el usuario ha iniciado sesión como administrador
if (!isset($_SESSION['admin'])) {
    ob_end_clean();
    header("Location:login_bienes.php");
    exit();
}

// ============================================================================
// CONFIGURACIÓN DE LA BASE DE DATOS
// ============================================================================

$servername = "localhost";
$username = "root";
$password = "123456";
$database = "bienes_plandes2a";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die("Conexión Fallida: " . $conn->connect_error);
}

// ============================================================================
// OBTENER AÑOS DISPONIBLES EN LA BASE DE DATOS
// ============================================================================

$sql_anios = "SELECT DISTINCT YEAR(STR_TO_DATE(fecha_traslado, '%d/%m/%Y')) AS anio 
              FROM traslados 
              WHERE fecha_traslado IS NOT NULL 
              ORDER BY anio DESC";
$result_anios = $conn->query($sql_anios);
$anios_disponibles = [];
if ($result_anios && $result_anios->num_rows > 0) {
    while ($row = $result_anios->fetch_assoc()) {
        $anios_disponibles[] = $row['anio'];
    }
}

// ============================================================================
// DETERMINAR AÑO SELECCIONADO
// ============================================================================

$anio_seleccionado = isset($_GET['anio']) && !empty($_GET['anio']) ? intval($_GET['anio']) : date('Y');
// Si no hay años disponibles, usar el año actual
if (empty($anios_disponibles)) {
    $anios_disponibles = [date('Y')];
}

// ============================================================================
// LÓGICA DE EXPORTACIÓN A EXCEL (POR MES Y AÑO)
// ============================================================================

$exportar_excel = false;
$mes_exportar = '';
$nombres_meses = array(
    '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril',
    '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto',
    '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'
);

if (isset($_GET['exportar']) && !empty($_GET['exportar'])) {
    $mes_exportar = $_GET['exportar'];
    
    if (array_key_exists($mes_exportar, $nombres_meses)) {
        $exportar_excel = true;
    }
}

if ($exportar_excel) {
    $nombre_mes = $nombres_meses[$mes_exportar];
    
    $sql_export = "SELECT 
                    t.*, 
                    b.descripcion, 
                    r1.nombre AS nombre_anterior, 
                    r2.nombre AS nombre_nuevo
                 FROM traslados t
                 LEFT JOIN bienes b ON t.codigo_bien = b.codigo_bien
                 LEFT JOIN responsables r1 ON t.cedula_resp_anterior = r1.cedula
                 LEFT JOIN responsables r2 ON t.cedula_nuevo_resp = r2.cedula
                 WHERE MONTH(STR_TO_DATE(t.fecha_traslado, '%d/%m/%Y')) = '$mes_exportar' 
                   AND YEAR(STR_TO_DATE(t.fecha_traslado, '%d/%m/%Y')) = $anio_seleccionado 
                 ORDER BY STR_TO_DATE(t.fecha_traslado, '%d/%m/%Y') ASC";
                   
    $resultado_export = $conn->query($sql_export);
    
    if ($resultado_export && $resultado_export->num_rows > 0) {
        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=reporte_traslados_" . $nombre_mes . "_" . $anio_seleccionado . ".xls");
        header("Pragma: no-cache");
        header("Expires: 0");
        
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
        echo '<h1 style="text-align:center;">REPORTE DE TRASLADOS - ' . strtoupper($nombre_mes) . ' ' . $anio_seleccionado . '</h1>';
        echo '<p style="text-align:center;">Fecha de generación: ' . date('d/m/Y H:i:s') . '</p>';
        echo '<br>';
        echo '<table border="1">
                <tr style="background-color:#337ab7; color:white;">
                    <th>N°</th>
                    <th>Fecha</th>
                    <th>Código Bien</th>
                    <th>Descripción</th>
                    <th>Responsable Anterior</th>
                    <th>Departamento Anterior</th>
                    <th>Nuevo Responsable</th>
                    <th>Nuevo Departamento</th>
                </tr>';
        
        $contador = 1;
        while ($row = $resultado_export->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . $contador++ . '</td>';
            echo '<td>' . ($row['fecha_traslado'] ?? 'N/A') . '</td>';
            echo '<td>' . ($row['codigo_bien'] ?? 'N/A') . '</td>';
            echo '<td>' . ($row['descripcion'] ?? 'N/A') . '</td>';
            echo '<td>' . ($row['cedula_resp_anterior'] . ' - ' . ($row['nombre_anterior']) ?? 'N/A') . '</td>';
            echo '<td>' . ($row['dep_anterior'] ?? 'N/A') . '</td>';
            echo '<td>' . ($row['cedula_nuevo_resp'] . ' - ' . ($row['nombre_nuevo']) ?? 'N/A') . '</td>';
            echo '<td>' . ($row['nuevo_dep'] ?? 'N/A') . '</td>';
            echo '</tr>';
        }

        echo '</table></body></html>';
        exit();
    } else {
        echo "<script>alert('No hay traslados registrados en " . $nombre_mes . " " . $anio_seleccionado . "'); window.location.href='reporte_traslados_mes.php?anio=$anio_seleccionado';</script>";
        exit();
    }
}

// ============================================================================
// LÓGICA DE VISUALIZACIÓN EN PANTALLA
// ============================================================================

$resultados = [];
$mes_seleccionado = '';
$mensaje = '';

if (isset($_GET['ver']) && !empty($_GET['ver'])) {
    $mes_seleccionado = $_GET['ver'];
    
    if (array_key_exists($mes_seleccionado, $nombres_meses)) {
        $sql_busqueda = "SELECT 
                            t.*, 
                            b.descripcion, 
                            r1.nombre AS nombre_anterior, 
                            r2.nombre AS nombre_nuevo
                         FROM traslados t
                         LEFT JOIN bienes b ON t.codigo_bien = b.codigo_bien
                         LEFT JOIN responsables r1 ON t.cedula_resp_anterior = r1.cedula
                         LEFT JOIN responsables r2 ON t.cedula_nuevo_resp = r2.cedula
                         WHERE MONTH(STR_TO_DATE(t.fecha_traslado, '%d/%m/%Y')) = '$mes_seleccionado' 
                           AND YEAR(STR_TO_DATE(t.fecha_traslado, '%d/%m/%Y')) = $anio_seleccionado 
                         ORDER BY STR_TO_DATE(t.fecha_traslado, '%d/%m/%Y') ASC";

        $resultado = $conn->query($sql_busqueda);
        if ($resultado && $resultado->num_rows > 0) {
            while ($row = $resultado->fetch_assoc()) { 
                $resultados[] = $row; 
            }
            $mensaje = '<div style="background-color:#d4edda; color:#155724; padding:12px; margin:15px 0; border-radius:5px; text-align:center;">✅ Se encontraron ' . $resultado->num_rows . ' traslados en ' . $nombres_meses[$mes_seleccionado] . ' ' . $anio_seleccionado . '.</div>';
        } else {
            $mensaje = '<div style="background-color:#f8d7da; color:#721c24; padding:12px; margin:15px 0; border-radius:5px; text-align:center;">❌ No hay registros para este mes en ' . $anio_seleccionado . '.</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reporte de Traslados por Mes</title>
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body {
    background-color: #cfe0fc;
    color: #333;
    line-height: 1.6;
    padding: 20px;
}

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

.container {
    max-width: 1000px;
    margin: 0 auto;
    background-color: white;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    padding: 30px;
    background-color: rgba(211, 220, 242, 0.8);
    backdrop-filter: blur(2px);
    position: relative;
}

/* Selector de año - Posicionado en la esquina superior derecha */
.selector-anio {
    position: absolute;
    top: 20px;
    right: 20px;
    z-index: 10;
}

.selector-anio label {
    font-weight: bold;
    margin-right: 10px;
    color: #003399;
}

.selector-anio select {
    padding: 8px 12px;
    border-radius: 5px;
    border: 1px solid #ccc;
    background-color: white;
    font-size: 14px;
    cursor: pointer;
}

.selector-anio select:hover {
    border-color: #9ba5ba;
    background-color: #e0dede;
}

.selector-anio select:focus {
    outline: none;
    border-color: #9ba5ba;
    box-shadow: 0 0 5px rgba(51, 122, 183, 0.3);
}

.div1 {
    background-color: #d3dcf2;
    padding: 40px 90px 60px 90px;
    border-radius: 10px;
    background-color: rgba(211, 220, 242, 0.8);
    text-align: center;
}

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

.btn-operativo {
    background-color: #00183e;
}
.btn-operativo:hover {
    background-color: #274e91;
    transform: scale(1.05);
}

.btn-deteriorado {
    background-color: #00183e;
}
.btn-deteriorado:hover {
    background-color: #274e91;
    transform: scale(1.05);
}

.btn-desuso {
    background-color: #00183e;
}
.btn-desuso:hover {
    background-color: #274e91;
    transform: scale(1.05);
}

table {
    width: 100%;
    border-collapse: collapse;
    border: 1px solid black;
    margin-top: 20px;
    background-color: white;
}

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

td {
    padding: 12px;
    border: 1px solid #d6d4d4;
    text-align: center;
    font-size: 13px;
}

tbody tr:hover {
    background-color: #f5f5f5;
}

h1 {
    text-align: center;
    color: #212529;
    margin-bottom: 30px;
    font-size: 28px;
    border-bottom: 2px solid #003399;
    padding: 10px 10px 10px 10px;
}

h2 {
    text-align: center;
    color: #003399;
    margin-bottom: 20px;
    font-size: 22px;
}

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

.btn-ver { 
    background-color: #007bff; 
    display: block; 
    margin: 5px auto; 
    width: 100px; 
    font-size: 10px; 
    color: white; 
    text-decoration: none; 
    padding: 5px; 
    border-radius: 3px; 
}

.btn-ver:hover {
    background-color: #0056b3;
}

.anio-badge {
    display: inline-block;
    background-color: #003399;
    color: white;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 14px;
    margin-left: 10px;
}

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
    h1 {
        padding-right: 0;
        font-size: 24px;
    }
    .selector-anio {
        position: static;
        text-align: center;
        margin-bottom: 15px;
    }
}
</style>

<script>
function confirmarCancelar() {
    var anio = document.getElementById('selectorAnio').value;
    if(confirm('¿Está seguro que desea limpiar el filtro?')) {
        window.location.href = 'reporte_traslados_mes.php?anio=' + anio;
    }
}

function cambiarAnio() {
    var anio = document.getElementById('selectorAnio').value;
    window.location.href = 'reporte_traslados_mes.php?anio=' + anio;
}
</script>
</head>
<body>
<br>
<div class="container">
    <!-- Selector de año en la esquina superior derecha -->
    <div class="selector-anio">
        <label for="selectorAnio">Año:</label>
        <select id="selectorAnio" onchange="cambiarAnio()">
            <?php foreach($anios_disponibles as $anio): ?>
                <option value="<?php echo $anio; ?>" <?php echo ($anio == $anio_seleccionado) ? 'selected' : ''; ?>>
                    <?php echo $anio; ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <br>
    <h1>
        REPORTE DE TRASLADOS POR MES
    </h1>
    
    <?php echo $mensaje; ?>
    
    <div class="div1">
        <h2>Seleccionar Mes para Exportar Traslados</h2>
        <p style="margin-bottom: 20px; color: #555;">
            Seleccione un mes para descargar el archivo Excel o visualizar los registros del año <strong><?php echo $anio_seleccionado; ?></strong>.
        </p>
        
        <?php 
        $meses = array(
            '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', 
            '04' => 'Abril', '05' => 'Mayo', '06' => 'Junio',
            '07' => 'Julio', '08' => 'Agosto', '09' => 'Septiembre', 
            '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'
        );

        foreach($meses as $num => $nombre): ?>
            <div style="display:inline-block; margin-bottom: 10px;">
                <a href="reporte_traslados_mes.php?exportar=<?php echo $num; ?>&anio=<?php echo $anio_seleccionado; ?>" class="btn-download btn-operativo">
                    📥 Excel - <?php echo $nombre; ?>
                </a>
                <a href="reporte_traslados_mes.php?ver=<?php echo $num; ?>&anio=<?php echo $anio_seleccionado; ?>" class="btn-ver">Ver en pantalla</a>
            </div>    
        <?php endforeach; ?>    
    </div>
    
    <?php if (!empty($resultados)): ?>
    <hr style="margin: 30px 0;">
    
    <h2 style="color: #003399;">
        VISTA PREVIA DE RESULTADOS
        <span style="font-size: 16px; margin-left: 10px; color: #666;">
            <?php echo $nombres_meses[$mes_seleccionado] . ' ' . $anio_seleccionado; ?>
        </span>
    </h2>
    
    <div style="margin-bottom: 15px; background-color: white; padding: 15px; border-radius: 5px;">
        <strong>Total de traslados:</strong> <?php echo count($resultados); ?>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>N°</th>
                <th>Fecha</th>
                <th>Código Bien</th>
                <th>Descripción</th>
                <th>Responsable Anterior</th>
                <th>Departamento Anterior</th>
                <th>Nuevo Responsable</th>
                <th>Nuevo Departamento</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $contador = 1; 
            foreach ($resultados as $bien): 
            ?>
            <tr>
                <td><?php echo $contador++; ?></td>
                <td><center><?php echo htmlspecialchars($bien['fecha_traslado'] ?? 'N/A'); ?></center></td>
                <td><center><?php echo htmlspecialchars($bien['codigo_bien'] ?? 'N/A'); ?></center></td>
                <td><?php echo htmlspecialchars($bien['descripcion'] ?? 'N/A'); ?></td>
                <td><center><?php echo htmlspecialchars(($bien['cedula_resp_anterior'] ?? '') . ' - ' . ($bien['nombre_anterior'] ?? 'N/A')); ?></center></td>
                <td><center><?php echo htmlspecialchars($bien['dep_anterior'] ?? 'N/A'); ?></center></td>
                <td><center><?php echo htmlspecialchars(($bien['cedula_nuevo_resp'] ?? '') . ' - ' . ($bien['nombre_nuevo'] ?? 'N/A')); ?></center></td>
                <td><center><?php echo htmlspecialchars($bien['nuevo_dep'] ?? 'N/A'); ?></center></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <br>
    <center>
        <a href="reporte_traslados_mes.php?exportar=<?php echo htmlspecialchars($mes_seleccionado); ?>&anio=<?php echo $anio_seleccionado; ?>" class="btn-excel">
            📥 Descargar Excel
        </a>
        
        <a href="javascript:void(0);" onclick="confirmarCancelar()" class="btn-limpiar">
            🔄 Limpiar Filtro
        </a>
    </center>
    
    <?php endif; ?>
    
    <br>
    <center>
        <a href="home_bien.php"><button class="btn-regresar">⬅ Volver al Inicio</button></a>
    </center>
</div>

</body>
</html>

<?php
$conn->close();
ob_end_flush();
?>