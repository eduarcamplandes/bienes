<?php
// ============================================================================
// INICIO DEL ARCHIVO - CONFIGURACIÓN Y SEGURIDAD
// ============================================================================
ob_start();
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
$conn->set_charset("utf8");

if ($conn->connect_error) {
    die("Conexión Fallida: " . $conn->connect_error);
}

// Lista de descripciones genéricas para traducir el valor al nombre legible en el Excel
$lista_descripciones = [
    "Archivador" => "Archivador", "Aspiradora" => "Aspiradora", "Biblioteca" => "Biblioteca",
    "Cafetera" => "Cafetera", "Calculadora" => "Calculadora", "Camara Fotografica" => "Cámara Fotográfica",
    "Carreta" => "Carreta", "Computador Portatil" => "Computador Portátil", "Control Remoto" => "Control Remoto",
    "Corneta" => "Corneta", "CPU" => "CPU", "Encuadernadora" => "Encuadernadora",
    "Enfriador de Agua" => "Enfriador de Agua", "Equipo Archimovil" => "Equipo Archimovil",
    "Equipo de Sonido" => "Equipo de Sonido", "Escalera" => "Escalera", "Escaparate" => "Escaparate",
    "Escritorio" => "Escritorio", "Estante" => "Estante", "Extintor de Incendios" => "Extintor de Incendios",
    "Filtro para Agua" => "Filtro para Agua", "Gabinete" => "Gabinete", "Grabador" => "Grabador",
    "Graficadores" => "Graficadores", "Guillotina para Papel" => "Guillotina para Papel",
    "Horno Microondas" => "Horno Microondas", "Impresora" => "Impresora", "Licuadora" => "Licuadora",
    "Maquina de Escribir" => "Máquina de Escribir", "Mesa" => "Mesa", "Modulo de Informacion" => "Modulo de Información",
    "Monitor" => "Monitor", "Nevera" => "Nevera", "Pantalla de Proyeccion" => "Pantalla de Proyección",
    "Perchero" => "Perchero", "Pizarron Acrilico" => "Pizarrón Acrilico", "Planera" => "Planera",
    "Porta Diskette" => "Porta Diskette", "Regleta" => "Regleta", "Regulador" => "Regulador",
    "Ropero" => "Ropero", "Sacapunta" => "Sacapunta", "Silla" => "Silla", "Teclado" => "Teclado",
    "Telecopiadora" => "Telecopiadora", "Telefonera" => "Telefonera", "telefono" => "Teléfono",
    "Televisor" => "Televisor", "Tobo" => "Tobo", "UPS" => "UPS", "Video Beam" => "Video Beam"
];

// ============================================================================
// CAPTURAR FILTROS ENVIADOS POR POST
// ============================================================================
$cedula        = isset($_POST['cedula']) ? trim($_POST['cedula']) : '';
$departamento  = isset($_POST['departamento']) ? trim($_POST['departamento']) : '';
$descrip_gen   = isset($_POST['descrip_gen']) ? trim($_POST['descrip_gen']) : '';
$estado_actual = isset($_POST['estado_actual']) ? trim($_POST['estado_actual']) : '';
$codigo_bien   = isset($_POST['codigo_bien']) ? trim($_POST['codigo_bien']) : '';

// Construir la consulta SQL principal
$where_conditions = [];

if (!empty($cedula))        $where_conditions[] = "bienes.cedula = '" . $conn->real_escape_string($cedula) . "'";
if (!empty($departamento))  $where_conditions[] = "bienes.departamento = '" . $conn->real_escape_string($departamento) . "'";
if (!empty($descrip_gen))   $where_conditions[] = "bienes.descrip_gen = '" . $conn->real_escape_string($descrip_gen) . "'";
if (!empty($estado_actual)) $where_conditions[] = "bienes.estado_actual = '" . $conn->real_escape_string($estado_actual) . "'";
if (!empty($codigo_bien))   $where_conditions[] = "bienes.codigo_bien LIKE '%" . $conn->real_escape_string($codigo_bien) . "%'";

$where_sql = !empty($where_conditions) ? implode(' AND ', $where_conditions) : "1=1";

$sql_export = "SELECT bienes.*, responsables.nombre 
               FROM bienes
               LEFT JOIN responsables ON bienes.cedula = responsables.cedula
               WHERE $where_sql
               ORDER BY bienes.codigo_bien ASC";

$resultado_export = $conn->query($sql_export);

// ============================================================================
// CÁLCULO DE ESTADÍSTICAS (IGUAL QUE EN PANTALLA WEB)
// ============================================================================
$estadisticas_depto = [];
$estadisticas_descrip_gen = [];
$solo_descripcion = false;
$total_encontrados_filtros = 0;

if ($resultado_export && $resultado_export->num_rows > 0) {
    $total_encontrados_filtros = $resultado_export->num_rows;
    
    // Verificar si aplica estadística por departamento (solo descrip_gen)
    if (!empty($descrip_gen) && empty($cedula) && empty($departamento) && empty($estado_actual) && empty($codigo_bien)) {
        $solo_descripcion = true;
        $sql_est_depto = "SELECT departamento, COUNT(*) as cantidad,
                         ROUND(COUNT(*) * 100.0 / $total_encontrados_filtros, 2) as porcentaje
                         FROM bienes WHERE descrip_gen = '" . $conn->real_escape_string($descrip_gen) . "'
                         GROUP BY departamento ORDER BY cantidad DESC";
        $res_depto = $conn->query($sql_est_depto);
        if ($res_depto) while($row = $res_depto->fetch_assoc()) $estadisticas_depto[] = $row;
    } else {
        // Estadística general de la búsqueda
        $sql_est_gen = "SELECT descrip_gen, COUNT(*) as cantidad_filtrada
                       FROM bienes WHERE $where_sql GROUP BY descrip_gen ORDER BY cantidad_filtrada DESC";
        $res_est_gen = $conn->query($sql_est_gen);
        
        if ($res_est_gen) {
            while($row_est = $res_est_gen->fetch_assoc()) {
                $dg = $row_est['descrip_gen'];
                $row_est['porcentaje_filtrado'] = round(($row_est['cantidad_filtrada'] * 100.0 / $total_encontrados_filtros), 2);
                
                // Buscar el total en la base de datos de este ítem
                $sql_abs = "SELECT COUNT(*) as total_abs FROM bienes WHERE descrip_gen = '" . $conn->real_escape_string($dg) . "'";
                $res_abs = $conn->query($sql_abs);
                $total_abs = ($res_abs->fetch_assoc())['total_abs'];
                $row_est['cantidad_total_inventario'] = $total_abs;
                $row_est['porcentaje_inventario'] = ($total_abs > 0) ? round(($row_est['cantidad_filtrada'] * 100.0 / $total_abs), 2) : 0;
                
                $estadisticas_descrip_gen[] = $row_est;
            }
        }
    }
}

// ============================================================================
// GENERACIÓN DEL ARCHIVO EXCEL
// ============================================================================
if ($total_encontrados_filtros > 0) {
    $fecha_actual = date('d-m-Y');
    
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=reporte_busqueda_$fecha_actual.xls");
    header("Pragma: no-cache");
    header("Expires: 0");
    
    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
    echo '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
    
    // CABECERA DEL REPORTE
    echo '<h1 style="text-align:center;">REPORTE DE BIENES - RESULTADOS DE BÚSQUEDA</h1>';
    echo '<p style="text-align:center;">Fecha de generación: ' . date('d/m/Y') . '</p>';
    
    echo '<p><strong>Filtros aplicados:</strong> ';
    $filtros_text = [];
    if (!empty($cedula)) $filtros_text[] = "C.I.: $cedula";
    if (!empty($departamento)) $filtros_text[] = "Departamento: $departamento";
    if (!empty($descrip_gen)) {
        $desc = isset($lista_descripciones[$descrip_gen]) ? $lista_descripciones[$descrip_gen] : $descrip_gen;
        $filtros_text[] = "Descripción Genérica: $desc";
    }
    if (!empty($estado_actual)) $filtros_text[] = "Estado: $estado_actual";
    if (!empty($codigo_bien)) $filtros_text[] = "Código de Control ULA: $codigo_bien";
    
    echo !empty($filtros_text) ? implode(" | ", $filtros_text) : "Todos los registros";
    echo '</p>';
    
    // ------------------------------------------------------------------------
    // MOSTRAR TABLAS ESTADÍSTICAS EN EXCEL
    // ------------------------------------------------------------------------
    if ($solo_descripcion && !empty($estadisticas_depto)) {
        echo '<table border="1" style="margin-bottom: 20px;">';
        echo '<tr><th colspan="3" style="background-color:#003399; color:white; font-size: 16px;">DISTRIBUCIÓN DE BIENES POR DEPARTAMENTO</th></tr>';
        $desc = isset($lista_descripciones[$descrip_gen]) ? $lista_descripciones[$descrip_gen] : $descrip_gen;
        echo '<tr><td colspan="3" style="text-align:center;"><strong>Descripción Genérica seleccionada:</strong> ' . htmlspecialchars($desc) . '</td></tr>';
        echo '<tr style="background-color:#337ab7; color:white;">
                <th>Departamento</th>
                <th>Cantidad de Bienes</th>
                <th>Porcentaje del Total</th>
              </tr>';
        foreach ($estadisticas_depto as $est) {
            $depto_nombre = !empty($est['departamento']) ? $est['departamento'] : 'Sin asignar';
            echo '<tr>';
            echo '<td>' . htmlspecialchars($depto_nombre) . '</td>';
            echo '<td style="text-align:center;">' . $est['cantidad'] . '</td>';
            echo '<td style="text-align:center;">' . $est['porcentaje'] . '%</td>';
            echo '</tr>';
        }
        echo '<tr style="background-color:#e2e6ea; font-weight:bold;">
                <td>TOTAL</td>
                <td style="text-align:center;">' . $total_encontrados_filtros . '</td>
                <td style="text-align:center;">100%</td>
              </tr>';
        echo '</table><br><br>';
        
    } elseif (!empty($estadisticas_descrip_gen)) {
        echo '<table border="1" style="margin-bottom: 20px;">';
        echo '<tr><th colspan="5" style="background-color:#003399; color:white; font-size: 16px;">ESTADÍSTICAS POR DESCRIPCIÓN GENÉRICA</th></tr>';
        echo '<tr style="background-color:#337ab7; color:white;">
                <th>Descripción Genérica</th>
                <th>Cantidad en Búsqueda</th>
                <th>% en Búsqueda</th>
                <th>Cantidad Total en Inventario</th>
                <th>% del Inventario</th>
              </tr>';
        foreach ($estadisticas_descrip_gen as $est) {
            $dg_mostrar = !empty($est['descrip_gen']) ? $est['descrip_gen'] : 'Sin especificar';
            $nombre_mostrar = isset($lista_descripciones[$dg_mostrar]) ? $lista_descripciones[$dg_mostrar] : $dg_mostrar;
            echo '<tr>';
            echo '<td>' . htmlspecialchars($nombre_mostrar) . '</td>';
            echo '<td style="text-align:center;">' . $est['cantidad_filtrada'] . '</td>';
            echo '<td style="text-align:center;">' . $est['porcentaje_filtrado'] . '%</td>';
            echo '<td style="text-align:center;">' . $est['cantidad_total_inventario'] . '</td>';
            echo '<td style="text-align:center;">' . $est['porcentaje_inventario'] . '%</td>';
            echo '</tr>';
        }
        echo '<tr style="background-color:#e2e6ea; font-weight:bold;">
                <td>TOTAL</td>
                <td style="text-align:center;">' . $total_encontrados_filtros . '</td>
                <td style="text-align:center;">100%</td>
                <td style="text-align:center;">-</td>
                <td style="text-align:center;">-</td>
              </tr>';
        echo '</table><br><br>';
    }

    // ------------------------------------------------------------------------
    // MOSTRAR TABLA DE RESULTADOS PRINCIPAL EN EXCEL
    // ------------------------------------------------------------------------
    echo '<table border="1">';
    echo '<tr style="background-color:#003399; color:white;">
            <th colspan="11" style="font-size: 16px;">LISTADO DETALLADO DE BIENES</th>
          </tr>';
    echo '<tr style="background-color:#337ab7; color:white;">
            <th>N°</th>
            <th>Código</th>
            <th>Descripción</th>
            <th>Marca</th>
            <th>Modelo</th>
            <th>Serial</th>
            <th>C.I. Responsable</th>
            <th>Ubicación</th>
            <th>Fecha de Adquisición</th>
            <th>Estado</th>
            <th>% Det.</th>
        </tr>';
    
    $contador = 1;
    while ($row = $resultado_export->fetch_assoc()) {
        $responsable_completo = $row['cedula'] . ' - ' . ($row['nombre'] ?? '');
        
        echo '<tr>';
        echo '<td>' . $contador++ . '</td>';
        echo '<td>' . (isset($row['codigo_bien']) ? $row['codigo_bien'] : 'N/A') . '</td>';
        echo '<td>' . (isset($row['descripcion']) ? $row['descripcion'] : 'N/A') . '</td>';
        echo '<td>' . (isset($row['marca']) ? $row['marca'] : 'N/A') . '</td>';
        echo '<td>' . (isset($row['modelo']) ? $row['modelo'] : 'N/A') . '</td>';
        echo '<td>' . (isset($row['serial_fab']) ? $row['serial_fab'] : 'N/A') . '</td>';
        echo '<td>' . $responsable_completo . '</td>';
        echo '<td>' . (isset($row['departamento']) ? $row['departamento'] : 'N/A') . '</td>';
        echo '<td>' . (isset($row['fecha_ad']) ? $row['fecha_ad'] : 'N/A') . '</td>';
        echo '<td>' . (isset($row['estado_actual']) ? $row['estado_actual'] : 'N/A') . '</td>';
        echo '<td>' . (isset($row['porcentaje_deterioro']) ? $row['porcentaje_deterioro'] : '0') . '%</td>';
        echo '</tr>';
    }
    echo '</table></body></html>';
    
    $conn->close();
    exit();
} else {
    echo "<script>alert('No hay resultados que exportar.'); window.history.back();</script>";
    exit();
}
?>