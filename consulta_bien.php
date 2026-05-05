<?php
ob_start();
session_start();
if(!isset($_SESSION['admin'])){
    ob_end_clean();
    header("Location:login_bienes.php");
    exit();
}

$servername = "localhost";
$username = "root";
$password = "123456";
$database = "bienes_plandes2a";

// Crear Conexión
$conn = new mysqli($servername, $username, $password, $database);
$conn->set_charset("utf8");

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión Fallida: " . $conn->connect_error);
} 

$responsables = []; // Array para almacenar los responsables
$resultados = []; // Array para resultados de búsqueda
$mensaje = '';
$estadisticas_descrip_gen = []; // Array para estadísticas por descripción genérica
$estadisticas_depto = []; // Array para estadísticas por departamento
$solo_descripcion = false; // Bandera para detectar filtro único por descripción

// Obtener total general de bienes en todo el inventario
$sql_total_general = "SELECT COUNT(*) as total FROM bienes";
$result_total = $conn->query($sql_total_general);
$total_bienes_inventario = 0;
if ($result_total && $row_total = $result_total->fetch_assoc()) {
    $total_bienes_inventario = $row_total['total'];
}

// Obtener la lista de responsables (cédulas)
$sql_responsables = "SELECT responsables.*, departamentos.nombre AS nombre_depto 
                    FROM responsables 
                    LEFT JOIN departamentos ON responsables.id_departamento = departamentos.id 
                    ORDER BY responsables.cedula";
$result_responsables = $conn->query($sql_responsables);

if ($result_responsables && $result_responsables->num_rows > 0) {
    while ($row = $result_responsables->fetch_assoc()) {
        $responsables[] = $row;
    }
}

//obtener lista de departementos
$sql_departamento = "SELECT * FROM departamentos ORder by id";
$result_departamento = $conn->query($sql_departamento);

if ($result_departamento && $result_departamento->num_rows > 0) {
    while ($row = $result_departamento->fetch_assoc()) {
        $departamentos[] = $row;
    }
}

// Lista de descripciones genéricas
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

// PROCESAR BÚSQUEDA
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['button']) && $_POST['button'] == 'BUSCAR') {
    
    $cedula = isset($_POST['cedula']) ? trim($_POST['cedula']) : '';
    $departamento = isset($_POST['departamento']) ? trim($_POST['departamento']) : '';
    $descrip_gen = isset($_POST['descrip_gen']) ? trim($_POST['descrip_gen']) : '';
    $estado_actual = isset($_POST['estado_actual']) ? trim($_POST['estado_actual']) : '';
    $codigo_bien = isset($_POST['codigo_bien']) ? trim($_POST['codigo_bien']) : '';
    
    // Construir la consulta SQL dinámicamente
    $where_conditions = [];
    
    if (!empty($cedula)) {
        $cedula_escaped = $conn->real_escape_string($cedula);
        $where_conditions[] = "bienes.cedula = '$cedula_escaped'";
    }

    if (!empty($departamento)) {
        $departamento_escaped = $conn->real_escape_string($departamento);
        $where_conditions[] = "bienes.departamento = '$departamento_escaped'";
    }

    if (!empty($descrip_gen)) {
        $descrip_gen_escaped = $conn->real_escape_string($descrip_gen);
        $where_conditions[] = "bienes.descrip_gen = '$descrip_gen_escaped'";
    }
    
    if (!empty($estado_actual)) {
        $estado_escaped = $conn->real_escape_string($estado_actual);
        $where_conditions[] = "bienes.estado_actual = '$estado_escaped'";
    }
    
    if (!empty($codigo_bien)) {
        $codigo_escaped = $conn->real_escape_string($codigo_bien);
        $where_conditions[] = "bienes.codigo_bien LIKE '%$codigo_escaped%'";
    }
    
    // Si hay al menos un criterio de búsqueda
    if (!empty($where_conditions)) {
        $where_sql = implode(' AND ', $where_conditions);
        
        // Consultar los bienes CON los filtros aplicados
       $sql_busqueda = "SELECT bienes.*, responsables.nombre 
                        FROM bienes
                        INNER JOIN responsables ON bienes.cedula = responsables.cedula
                        WHERE $where_sql";
        $resultado = $conn->query($sql_busqueda);
        
        if ($resultado && $resultado->num_rows > 0) {
            while ($row = $resultado->fetch_assoc()) {
                $resultados[] = $row;
            }
            $total_encontrados_filtros = $resultado->num_rows;

            if (!empty($descrip_gen) && empty($cedula) && empty($departamento) && empty($estado_actual) && empty($codigo_bien)) {
                $solo_descripcion = true;
                // Estadísticas por departamento (solo cuando se filtra por una descripción específica)
                $sql_est_depto = "SELECT departamento, COUNT(*) as cantidad,
                                 ROUND(COUNT(*) * 100.0 / $total_encontrados_filtros, 2) as porcentaje
                                 FROM bienes WHERE descrip_gen = '" . $conn->real_escape_string($descrip_gen) . "'
                                 GROUP BY departamento ORDER BY cantidad DESC";
                $res_depto = $conn->query($sql_est_depto);
                while($row = $res_depto->fetch_assoc()) $estadisticas_depto[] = $row;
            } else {
                // Estadísticas generales de la búsqueda
                $sql_est_gen = "SELECT descrip_gen, COUNT(*) as cantidad_filtrada
                               FROM bienes WHERE $where_sql GROUP BY descrip_gen ORDER BY cantidad_filtrada DESC";
                $res_est_gen = $conn->query($sql_est_gen);
                
                while($row_est = $res_est_gen->fetch_assoc()) {
                    $dg = $row_est['descrip_gen'];
                    
                    // % en Búsqueda: (Cant. de este item en búsqueda / Total de items en búsqueda)
                    $row_est['porcentaje_filtrado'] = round(($row_est['cantidad_filtrada'] * 100.0 / $total_encontrados_filtros), 2);
                    
                    // Cantidad Total en Inventario: (Total absoluto de este item en la DB)
                    $sql_abs = "SELECT COUNT(*) as total_abs FROM bienes WHERE descrip_gen = '" . $conn->real_escape_string($dg) . "'";
                    $res_abs = $conn->query($sql_abs);
                    $total_abs = ($res_abs->fetch_assoc())['total_abs'];
                    $row_est['cantidad_total_inventario'] = $total_abs;
                    
                    // % del Inventario: (Cant. encontrada con filtros / Total absoluto de esa categoría)
                    // Ejemplo: 59 encontradas / 96 totales = 61.46%
                    $row_est['porcentaje_inventario'] = ($total_abs > 0) ? round(($row_est['cantidad_filtrada'] * 100.0 / $total_abs), 2) : 0;
                    
                    $estadisticas_descrip_gen[] = $row_est;
                }
            }
            $mensaje = '<div style="background-color:#d4edda; color:#155724; padding:12px; margin:15px 0; border-radius:5px; text-align:center;">✅ Se encontraron '.$total_encontrados_filtros.' bien(es)</div>';
        } else {
            $mensaje = '<div style="background-color:#edd4bb; color:#66370e; padding:12px; margin:15px 0; border-radius:5px; text-align:center;">¡ No se encontraron resultados !</div>';
        }
    } else {
        $mensaje = '<div style="background-color:#edd4bb; color:#66370e; padding:12px; margin:15px 0; border-radius:5px; text-align:center;">¡ Seleccione al menos un filtro !</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta de Bien</title>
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
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            padding: 30px;
            background-color: rgba(211, 220, 242, 0.8);
            backdrop-filter: blur(2px);
        }
        .div1 {
          background-color: #d3dcf2;
          padding: 40px 90px 60px 90px;
          border-radius: 10px;
          background-color: rgba(211, 220, 242, 0.8);
        }

        .table_responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin: 20px 0;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); 
        }

        .table_responsive table {
            min-width: 900px;
            width: 100%;
            border-collapse: collapse;
        }

        table { 
            width: 100%; 
            border-collapse: collapse; 
            border: 1px solid black;
            table-layout: fixed;
            word-wrap: break-word;
        }

        th, td { 
            padding: 8px;
            border: 1px solid #d6d4d4; 
            text-align: center; 
            font-size: 12px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Definir anchos específicos para cada columna */
        th:nth-child(1) { width: 5%; }  /* N° */
        th:nth-child(2) { width: 12%; } /* Código */
        th:nth-child(3) { width: 21%; } /* Descripción */
        th:nth-child(4) { width: 6%; }  /* Marca */
        th:nth-child(5) { width: 10%; } /* C.I. Responsable */
        th:nth-child(6) { width: 15%; } /* Ubicación */
        th:nth-child(7) { width: 11%; } /* Fecha */
        th:nth-child(7) { width: 10%; } /* estado actual */
        th:nth-child(8) { width: 10%; } /* % Deterioro */

        /* Hover effect para mostrar texto completo en caso de truncamiento */
        tr:hover td, th {
            white-space: normal;
            word-wrap: break-word;
            background-color: #e0dede;
        }

        th { 
            background-color: #337ab7; 
            color: #d1d1d1; 
            border: 1px solid #336ab7;
        }
        td {  
            border: 1px solid #d6d4d4;  
        }


        /* Estilos para la tabla de estadísticas */
        .stats-table {
            margin-bottom: 30px;
            border: 2px solid #003399;
        }
        
        .stats-table th {
            background-color: #337ab7;
            color: white;
        }
        
        .stats-table td {
            border-radius: 10px;
          background-color: rgba(211, 220, 242, 0.8);
          border: 1px solid #ffffff;
        }
        
        .stats-container {
            background-color: #e8f0fe;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            background-color: rgba(211, 220, 242, 0.8);
            backdrop-filter: blur(2px);
        }
        
        .stats-title {
            color: #003399;
            margin-bottom: 15px;
            font-size: 20px;
            text-align: center;
        }

        h1 {
            text-align: center;
            color: #212529;
            margin-bottom: 30px;
            font-size: 28px;
            border-bottom: 2px solid #003399;
            padding-bottom: 10px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }

        input[type="text"],
        select {
            width: 500px;
            padding: 5px;
            border: 1px solid #b3b6ba;
            border-radius: 5px;
            font-size: 16px;
            transition: border 0.3s;
        }

        input[type="text"]:focus,
        select:focus {
            border-color: #030303;
            outline: none;
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.3);
        }

        .btn-submit {
            margin-left: 10px;
            margin-right: 10px;
            width: 200px;
            padding: 10px;
            background-color: #00183e;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.5s;
        }

        .btn-submit:hover {
            background-color: #274e91;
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
        }

        .btn-regresar:hover {
            background-color: #bd1724;
            transform: scale(1.1);
        }

        .btn-reporte {
            margin-left: 10px;
            margin-right: 10px;
            width: 200px;
            padding: 10px;
            background-color: #3e8a57;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.7s;
        }

        .btn-reporte:hover {
            background-color: #4ead6d;
            transform: scale(1.1);
        }

        .btn-excel {
            margin-left: 10px;
            margin-right: 10px;
            width: 280px;
            padding: 10px;
            background-color: #217346;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.5s;
        }
        .btn-excel:hover {
            background-color: #1e6b41;
            transform: scale(1.05);
        }

        .required::after {
            content: " *";
            color: #e74c3c;
        }

        .filtro-info {
            background-color: #c6d7f5;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 14px;
            border-left: 3px solid #003399;

        }

        @media (max-width: 600px) {
            .container {
                padding: 15px;
            }
            input {
              width: 100%;
            }
            }
            
            h1 {
                font-size: 24px;
            }
        }
        </style>
        <script> 
        function confirmarCancelar() {
            if(confirm('¿Está seguro que desea cancelar la búsqueda?')) {
                window.location.href = 'consulta_bien.php';
            }
        }
        
        function autoLlenarDepartamento() {
            const selectRes = document.getElementById('responsable_select');
            const selectDepto = document.getElementById('departamento_select');
            const opcionSeleccionada = selectRes.options[selectRes.selectedIndex];
            const deptoAsignado = opcionSeleccionada.getAttribute('data-depto');
            
            if (deptoAsignado) {
                selectDepto.value = deptoAsignado;
            } else {
                selectDepto.value = "";
            }
        }
    </script>

</head>
<body>
  <br>
  <br>
  <div class="container">
    <h1>CONSULTA DE BIEN</h1>
    <?php echo $mensaje; ?>
            
    <form action="" method="post" >
      <div align="center" class="div1">
            <br>
            <th><em><strong><label>C.I. DEL RESPONSABLE</label></strong></em></th>
            <td><select name="cedula" id="responsable_select" onchange="autoLlenarDepartamento()">
                        <option value="">---</option>
                    <?php foreach ($responsables as $responsable): ?>
                        <option value="<?php echo htmlspecialchars($responsable['cedula']); ?>" 
                                data-depto="<?php echo htmlspecialchars($responsable['nombre_depto']); ?>"
                                <?php echo (isset($_POST['cedula']) && $_POST['cedula'] == $responsable['cedula']) ? 'selected' : ''; ?>>
                            <?php 
                            echo htmlspecialchars($responsable['cedula'] . ' - ' . ($responsable['nombre'] ?? '')); 
                            ?>
                        </option>
                        <?php endforeach; ?>  
                    </select> </td>
            <br>
            <br>
            <br>        
            <th><em><strong><label>UBICACION (DEPARTAMENTO)</label></strong></em></th>
            <td>
                <select name="departamento" id="departamento_select">
                    <option value="">---</option>
                    <?php foreach ($departamentos as $depto): ?>
                        <option value="<?php echo htmlspecialchars($depto['nombre']); ?>" 
                                <?php echo (isset($_POST['departamento']) && $_POST['departamento'] == $depto['nombre']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($depto['nombre']); ?>
                        </option>
                    <?php endforeach; ?>      
                </select> 
            </td>
            <br>
            <br>
            <br>
            <th><em><strong><label>DESCRIPCION GENERICA</label></strong></em></th>
            <td>
                <select name="descrip_gen">
                    <option value="">---</option>
                    <?php 
                    foreach ($lista_descripciones as $valor => $texto) {
                        $selected = (isset($_POST['descrip_gen']) && $_POST['descrip_gen'] == $valor) ? 'selected' : '';
                        echo "<option value=\"$valor\" $selected>$texto</option>";
                    }
                    ?>
                </select> 
            </td>
            <br>
            <br>
            <br>
            <th><em><strong><label>ESTADO ACTUAL DEL BIEN</label></strong></em></th>
            <td><select name="estado_actual" id="estado_actual">
                        <option value="">---</option>
                        <option value="Operativo" <?php echo (isset($_POST['estado_actual']) && $_POST['estado_actual'] == 'Operativo') ? 'selected' : ''; ?>>Operativo</option>
                        <option value="Desuso" <?php echo (isset($_POST['estado_actual']) && $_POST['estado_actual'] == 'Desuso') ? 'selected' : ''; ?>>Desuso</option>
                        <option value="Deteriorado" <?php echo (isset($_POST['estado_actual']) && $_POST['estado_actual'] == 'Deteriorado') ? 'selected' : ''; ?>>Deteriorado</option>
                      </select></td>
            <br>
            <br>
            <br>
            <th><em><strong><label>CÓDIGO DE CONTROL ULA</label></strong></em></th>
            <td><input type="text" name="codigo_bien" maxlength="13" value="<?php echo isset($_POST['codigo_bien']) ? htmlspecialchars($_POST['codigo_bien']) : ''; ?>" placeholder="Ingrese el código de control"></td>
      </div>
      <br>
      <div class="filtro-info">
          <center><strong>Nota:</strong> Puede buscar usando uno o más filtros. Si no selecciona ningún filtro, no se mostrarán resultados.</center>
      </div>
      <br>
      <center>
            <input type="button" name="cancelar" value="CANCELAR" class="btn-submit" onclick="confirmarCancelar()">
            <input type="submit" name="button" id="button" value="BUSCAR" class="btn-submit">
      </center>
    </form>
    
  <?php if (!empty($resultados)): ?>
    <hr style="margin: 30px 0;">
    <h2 style="color: #003399;">RESULTADOS DE LA BÚSQUEDA</h2>
    
    <?php if ($solo_descripcion && !empty($estadisticas_depto)): ?>
        <!-- MOSTRAR TABLA DE DISTRIBUCIÓN POR DEPARTAMENTO -->
        <div class="stats-container">
            <h3 class="stats-title"> DISTRIBUCIÓN DE BIENES POR DEPARTAMENTO</h3>
            <p style="text-align: center; margin-bottom: 20px;">
                <strong>Descripción Genérica seleccionada:</strong> 
                <?php 
                $descripcion_mostrar = isset($lista_descripciones[$descrip_gen]) ? $lista_descripciones[$descrip_gen] : $descrip_gen;
                echo htmlspecialchars($descripcion_mostrar ?: 'Sin especificar');
                ?>
                <br>
                <strong>Total de bienes encontrados:</strong> <?php echo count($resultados); ?>
            </p>
            
            <table class="stats-table">
                <thead>
                    <tr>
                        <th>Departamento</th>
                        <th>Cantidad de Bienes</th>
                        <th>Porcentaje del Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($estadisticas_depto as $estadistica): 
                        $depto_nombre = !empty($estadistica['departamento']) ? $estadistica['departamento'] : 'Sin asignar';
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($depto_nombre); ?></strong></td>
                        <td><?php echo $estadistica['cantidad']; ?> bien(es)</td>
                        <td>
                            <?php echo $estadistica['porcentaje']; ?>%
                            <div style="background-color: #e9ecef; height: 5px; width: 100%; margin-top: 5px; border-radius: 3px;">
                                <div style="background-color: #003399; height: 5px; width: <?php echo $estadistica['porcentaje']; ?>%; border-radius: 3px;"></div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background-color: #e2e6ea; font-weight: bold;">
                        <td>TOTAL</td>
                        <td><?php echo count($resultados); ?> bien(es)</td>
                        <td>100%</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <table>
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Código</th>
                    <th>Descripción</th>
                    <th>Marca</th>
                    <th>C.I. Responsable</th>
                    <th>Ubicación (Departamento)</th>
                    <th>Fecha de Adquisición</th>
                    <th>Estado del Bien</th>
                    <th>Porcentaje de Deterioro</th>
                </tr>
            </thead>
            <tbody>
                <?php $contador = 1; ?>
                <?php foreach ($resultados as $bien): ?>
                <tr>
                    <td><?php echo $contador++; ?></td>
                    <td><center><?php echo htmlspecialchars($bien['codigo_bien'] ?? 'N/A'); ?></center></td>
                    <td><center><?php echo htmlspecialchars($bien['descripcion'] ?? 'N/A'); ?></center></td>
                    <td><center><?php echo htmlspecialchars($bien['marca'] ?? 'N/A'); ?></center></td>
                    <td><center><?php echo htmlspecialchars($bien['cedula'] . ' - ' . ($bien['nombre']) ?? 'N/A'); ?></center></td>
                    <td><center><?php echo htmlspecialchars($bien['departamento'] ?? 'N/A'); ?></center></td>
                    <td><center><?php echo htmlspecialchars($bien['fecha_ad'] ?? 'N/A'); ?></center></td>
                    <td><center><?php echo htmlspecialchars($bien['estado_actual'] ?? 'N/A'); ?></center></td>
                    <td><center><?php echo htmlspecialchars($bien['porcentaje_deterioro'] ?? 'N/A'); ?>%</center></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
    <?php else: ?>
        <!-- MOSTRAR TABLA NORMAL CON ESTADÍSTICAS POR DESCRIPCIÓN GENÉRICA -->
        <div style="margin-bottom: 15px;">
            <?php if (!empty($_POST['estado_actual'])): ?>
                <strong>Estado Actual:</strong> <?php echo htmlspecialchars($_POST['estado_actual']); ?><br>
            <?php endif; ?>
            <strong>Total de bienes:</strong> <?php echo count($resultados); ?>
        </div>
        
        <!-- ESTADÍSTICAS POR DESCRIPCIÓN GENÉRICA -->
        <?php if (!empty($estadisticas_descrip_gen)): ?>
        <div class="stats-container">
            <h3 class="stats-title"> ESTADÍSTICAS POR DESCRIPCIÓN GENÉRICA</h3>
            <table class="stats-table">
                <thead>
                    <tr>
                        <th>Descripción Genérica</th>
                        <th>Cantidad en Búsqueda</th>
                        <th>% en Búsqueda</th>
                        <th>Cantidad Total en Inventario</th>
                        <th>% del Inventario (Busq. vs Total)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($estadisticas_descrip_gen as $estadistica): 
                        $descrip_gen_mostrar = !empty($estadistica['descrip_gen']) ? $estadistica['descrip_gen'] : 'Sin especificar';
                        $nombre_mostrar = isset($lista_descripciones[$descrip_gen_mostrar]) ? $lista_descripciones[$descrip_gen_mostrar] : $descrip_gen_mostrar;
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($nombre_mostrar); ?></strong></td>
                        <td><?php echo $estadistica['cantidad_filtrada']; ?> bien(es)</td>
                        <td>
                            <?php echo $estadistica['porcentaje_filtrado']; ?>%
                            <div style="background-color: #e9ecef; height: 5px; width: 100%; margin-top: 5px; border-radius: 3px;">
                                <div style="background-color: #003399; height: 5px; width: <?php echo $estadistica['porcentaje_filtrado']; ?>%; border-radius: 3px;"></div>
                            </div>
                        </td>
                        <td><?php echo $estadistica['cantidad_total_inventario']; ?> bien(es)</td>
                        <td>
                            <?php echo $estadistica['porcentaje_inventario']; ?>%
                            <div style="background-color: #e9ecef; height: 5px; width: 100%; margin-top: 5px; border-radius: 3px;">
                                <div style="background-color: #28a745; height: 5px; width: <?php echo $estadistica['porcentaje_inventario']; ?>%; border-radius: 3px;"></div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background-color: #e2e6ea; font-weight: bold;">
                        <td>TOTAL</td>
                        <td><?php echo count($resultados); ?> bien(es)</td>
                        <td>100%</td>
                        <td></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>
        
        <table>
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Código</th>
                    <th>Descripción</th>
                    <th>Marca</th>
                    <th>C.I. Responsable</th>
                    <th>Ubicación (Departamento)</th>
                    <th>Fecha de Adquisición</th>
                    <th>Estado del Bien</th>
                    <th>Porcentaje de Deterioro</th>
                </tr>
            </thead>
            <tbody>
                <?php $contador = 1; ?>
                <?php foreach ($resultados as $bien): ?>
                <tr>
                    <td><?php echo $contador++; ?></td>
                    <td><center><?php echo htmlspecialchars($bien['codigo_bien'] ?? 'N/A'); ?></center></td>
                    <td><center><?php echo htmlspecialchars($bien['descripcion'] ?? 'N/A'); ?></center></td>
                    <td><center><?php echo htmlspecialchars($bien['marca'] ?? 'N/A'); ?></center></td>
                    <td><center><?php echo htmlspecialchars($bien['cedula'] . ' - ' . ($bien['nombre']) ?? 'N/A'); ?></center></td>
                    <td><center><?php echo htmlspecialchars($bien['departamento'] ?? 'N/A'); ?></center></td>
                    <td><center><?php echo htmlspecialchars($bien['fecha_ad'] ?? 'N/A'); ?></center></td>
                    <td><center><?php echo htmlspecialchars($bien['estado_actual'] ?? 'N/A'); ?></center></td>
                    <td><center><?php echo htmlspecialchars($bien['porcentaje_deterioro'] ?? 'N/A'); ?>%</center></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    
    <?php endif; ?>
    
    <?php if (!empty($resultados)): ?>
        <br>
        <center>
            <form action="reporte_busqueda.php" method="POST" style="display: inline-block;">
                <input type="hidden" name="cedula" value="<?php echo isset($cedula) ? htmlspecialchars($cedula) : ''; ?>">
                <input type="hidden" name="departamento" value="<?php echo isset($departamento) ? htmlspecialchars($departamento) : ''; ?>">
                <input type="hidden" name="descrip_gen" value="<?php echo isset($descrip_gen) ? htmlspecialchars($descrip_gen) : ''; ?>">
                <input type="hidden" name="estado_actual" value="<?php echo isset($estado_actual) ? htmlspecialchars($estado_actual) : ''; ?>">
                <input type="hidden" name="codigo_bien" value="<?php echo isset($codigo_bien) ? htmlspecialchars($codigo_bien) : ''; ?>">
                
                <button type="submit" class="btn-excel" style="margin-bottom: 10px;">
                    📥 Descargar Resultados de Búsqueda
                </button>
            </form>
        </center>
    <?php endif; ?>
    <br>
    <center><a href="home_bien.php"><button class="btn-regresar">⬅ Volver al Inicio</button></a>
    <a href="reporte_bienes.php"><button class="btn-reporte">Reporte por Estado</button></a>
    <a href="reporte_bienes_dep.php"><button class="btn-reporte">Reporte por Depto.</button></a>
    </center>
  </div>
</body> 
</html>
<?php
$conn->close();
ob_end_flush();
?>