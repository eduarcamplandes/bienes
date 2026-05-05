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

$responsables = [];
$bienes = [];
$resultados = [];
$mensaje = '';
$tipo_busqueda = '';

// Mensaje de éxito si viene de adjuntar PDF
if(isset($_SESSION['mensaje_consulta'])) {
    $mensaje = $_SESSION['mensaje_consulta'];
    unset($_SESSION['mensaje_consulta']);
}

// Obtener la lista de responsables
$sql_responsables = "SELECT * FROM responsables ORDER BY cedula";
$result_responsables = $conn->query($sql_responsables);
if ($result_responsables && $result_responsables->num_rows > 0) {
    while ($row = $result_responsables->fetch_assoc()) {
        $responsables[] = $row;
    }
}

// Obtener la lista de bienes
$sql_bienes = "SELECT codigo_bien, descripcion FROM bienes ORDER BY codigo_bien";
$result_bienes = $conn->query($sql_bienes);
if ($result_bienes && $result_bienes->num_rows > 0) {
    while ($row = $result_bienes->fetch_assoc()) {
        $bienes[] = $row;
    }
}

// PROCESAR BÚSQUEDA
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['button']) && $_POST['button'] == 'BUSCAR') {
    
    $cedula = isset($_POST['cedula']) ? trim($_POST['cedula']) : '';
    $codigo_bien = isset($_POST['codigo_bien']) ? trim($_POST['codigo_bien']) : '';
    
    // Construir la consulta base
    $sql_busqueda = "SELECT 
                    t.*, 
                    b.descripcion, 
                    r1.nombre AS nombre_anterior, 
                    r2.nombre AS nombre_nuevo
                 FROM traslados t
                 LEFT JOIN bienes b ON t.codigo_bien = b.codigo_bien
                 LEFT JOIN responsables r1 ON t.cedula_resp_anterior = r1.cedula
                 LEFT JOIN responsables r2 ON t.cedula_nuevo_resp = r2.cedula";
    
    $condiciones = [];
    $parametros = [];
    
    if (!empty($cedula) && !empty($codigo_bien)) {
        $tipo_busqueda = 'ambos';
        $cedula = $conn->real_escape_string($cedula);
        $codigo_bien = $conn->real_escape_string($codigo_bien);
        
        $condiciones[] = "(t.cedula_nuevo_resp = '$cedula' OR t.cedula_resp_anterior = '$cedula')";
        $condiciones[] = "t.codigo_bien = '$codigo_bien'";
        
    } elseif (!empty($cedula)) {
        $tipo_busqueda = 'responsable';
        $cedula = $conn->real_escape_string($cedula);
        
        $condiciones[] = "(t.cedula_nuevo_resp = '$cedula' OR t.cedula_resp_anterior = '$cedula')";
        
    } elseif (!empty($codigo_bien)) {
        $tipo_busqueda = 'bien';
        $codigo_bien = $conn->real_escape_string($codigo_bien);
        
        $condiciones[] = "t.codigo_bien = '$codigo_bien'";
    }
    
    if (!empty($condiciones)) {
        $sql_busqueda .= " WHERE " . implode(" AND ", $condiciones);
        $sql_busqueda .= " ORDER BY t.id DESC";
        
        $resultado = $conn->query($sql_busqueda);
        
        if ($resultado && $resultado->num_rows > 0) {
            while ($row = $resultado->fetch_assoc()) {
                $resultados[] = $row;
            }
            $mensaje = '<div style="background-color:#d4edda; color:#155724; padding:12px; margin:15px 0; border-radius:5px; text-align:center; font-weight:bold;">
                        ✅ Se encontraron ' . $resultado->num_rows . ' traslado(s)
                       </div>';
        } else {
            $mensaje = '<div style="background-color:#edd4bb; color:#66370e; padding:12px; margin:15px 0; border-radius:5px; text-align:center; font-weight:bold;">
                        ¡ No se encontraron traslados con los criterios seleccionados !
                       </div>';
        }
    } else {
        $mensaje = '<div style="background-color:#edd4bb; color:#66370e; padding:12px; margin:15px 0; border-radius:5px; text-align:center; font-weight:bold;">
                    ¡ Por favor seleccione al menos un criterio de búsqueda !
                   </div>';
    }
}

// PROCESAR SUBIDA DE PDF FIRMADO
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['subir_pdf']) && isset($_FILES['archivo_firmado'])) {
    
    $id_traslado = $conn->real_escape_string($_POST['id_traslado']);
    
    // Verificar si se subió un archivo
    if(isset($_FILES['archivo_firmado']) && $_FILES['archivo_firmado']['error'] == 0) {
        $directorio = "uploads/autorizaciones/";
        
        // Crear el directorio si no existe
        if (!file_exists($directorio)) {
            mkdir($directorio, 0777, true);
        }
        
        // Validar el tipo de archivo
        $tipo_archivo = strtolower(pathinfo($_FILES['archivo_firmado']['name'], PATHINFO_EXTENSION));
        
        if($tipo_archivo != "pdf") {
            $_SESSION['mensaje_consulta'] = '<div style="background-color:#f8d7da; color:#721c24; padding:12px; margin:15px 0; border-radius:5px; text-align:center; font-weight:bold;">
                        ❌ Error: Solo se permiten archivos PDF.
                       </div>';
        } elseif($_FILES['archivo_firmado']['size'] > 5000000) {
            $_SESSION['mensaje_consulta'] = '<div style="background-color:#f8d7da; color:#721c24; padding:12px; margin:15px 0; border-radius:5px; text-align:center; font-weight:bold;">
                        ❌ Error: El archivo es demasiado grande. Máximo 5MB.
                       </div>';
        } else {
            // Generar nombre único para el archivo
            $nombre_archivo = time() . '_firmado_' . $id_traslado . '.pdf';
            $ruta_completa = $directorio . $nombre_archivo;
            
            if(move_uploaded_file($_FILES['archivo_firmado']['tmp_name'], $ruta_completa)) {
                // ACTUALIZAR el campo archivo_autorizacion con la ruta del PDF firmado
                $sql_update = "UPDATE traslados SET archivo_autorizacion = '$ruta_completa' WHERE id = '$id_traslado'";
                
                if($conn->query($sql_update) === TRUE) {
                    $_SESSION['mensaje_consulta'] = '<div style="background-color:#d4edda; color:#155724; padding:12px; margin:15px 0; border-radius:5px; text-align:center; font-weight:bold;">
                        ✅ PDF firmado adjuntado exitosamente.
                       </div>';
                } else {
                    $_SESSION['mensaje_consulta'] = '<div style="background-color:#f8d7da; color:#721c24; padding:12px; margin:15px 0; border-radius:5px; text-align:center; font-weight:bold;">
                        ❌ Error al actualizar el registro: ' . $conn->error . '
                       </div>';
                }
            } else {
                $_SESSION['mensaje_consulta'] = '<div style="background-color:#f8d7da; color:#721c24; padding:12px; margin:15px 0; border-radius:5px; text-align:center; font-weight:bold;">
                        ❌ Error al subir el archivo.
                       </div>';
            }
        }
    } else {
        $_SESSION['mensaje_consulta'] = '<div style="background-color:#f8d7da; color:#721c24; padding:12px; margin:15px 0; border-radius:5px; text-align:center; font-weight:bold;">
                    ❌ Error al subir el archivo.
                   </div>';
    }
    
    // Redirigir para evitar reenvío del formulario
    header("Location: consulta_traslado.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta de Traslados</title>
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
            background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('consulta_traslado1.jpg');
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
        th { 
            background-color: #337ab7; 
            color: #d1d1d1; 
            padding: 2px; 
            text-align: center; 
            font-size: 13px; 
            position: sticky; 
            top: 0; 
            border: 1px solid #336ab7;
        }
        td { 
            padding: 2px; 
            border: 1px solid #d6d4d4; 
            text-align: center; 
            font-size: 13px; 
        }

        th:nth-child(1) { width: 3%; }
        th:nth-child(2) { width: 12%; }
        th:nth-child(3) { width: 16%; }
        th:nth-child(4) { width: 11%; }
        th:nth-child(5) { width: 10%; }
        th:nth-child(6) { width: 15%; }
        th:nth-child(7) { width: 11%; }
        th:nth-child(8) { width: 12%; }
        th:nth-child(9) { width: 10%; }

        tbody tr:hover { 
            background-color: #f5f5f5; 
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

        .btn-pdf-ver {
            background-color: #dc3545;
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 3px;
            display: inline-block;
            font-size: 12px;
            font-weight: bold;
        }

        .btn-pdf-subir {
            background-color: #ffc107;
            color: #000;
            padding: 8px 15px;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
        }

        .btn-pdf-subir:hover {
            background-color: #e0a800;
        }

        .required::after {
            content: " *";
            color: #e74c3c;
        }

        @media (max-width: 600px) {
            .container {
                padding: 15px;
            }
            input {
              width: 100%;
            }
            h1 {
                font-size: 24px;
            }
        }
        
        .badge {
            display: inline-block;
            padding: 3px 7px;
            font-size: 11px;
            font-weight: bold;
            border-radius: 3px;
            margin: 2px;
        }

        .badge-origen {
            background-color: #ffc107;
            color: #000;
        }

        .badge-destino {
            background-color: #28a745;
            color: #fff;
        }
        
        /* Estilos del Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.6);
            overflow-y: auto;
        }
        
        .modal-contenido {
            background-color: white;
            margin: 5% auto;
            padding: 25px;
            border-radius: 10px;
            width: 90%;
            max-width: 700px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .modal-contenido h3 {
            margin-bottom: 20px;
            color: #003399;
            text-align: center;
            font-size: 20px;
        }
        
        .modal-contenido input[type="file"] {
            margin: 15px auto;
            display: block;
            width: 100%;
            max-width: 400px;
        }
        
        .modal-contenido .file-info {
            font-size: 12px;
            color: #666;
            margin: 5px 0;
            text-align: center;
        }
        
        /* Estilos para la vista previa */
        .vista-previa-container {
            margin-top: 20px;
            border: 2px dashed #ccc;
            border-radius: 5px;
            padding: 10px;
            background-color: #f9f9f9;
            display: none;
        }
        
        .vista-previa-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .vista-previa-header span {
            font-weight: bold;
            color: #333;
            font-size: 14px;
        }
        
        .btn-cerrar-preview {
            background-color: #dc3545;
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            cursor: pointer;
            font-size: 14px;
            line-height: 25px;
            text-align: center;
        }
        
        .vista-previa-pdf {
            width: 100%;
            height: 400px;
            border: none;
            border-radius: 3px;
        }
        
        .archivo-info-detallada {
            background-color: #e7f3ff;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-size: 13px;
        }
        
        .archivo-info-detallada span {
            display: inline-block;
            margin-right: 20px;
            color: #003399;
        }
        
        .botones-modal {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn-cancelar-modal {
            margin-left: 10px;
            margin-right: 10px;
            padding: 10px 20px;
            background-color: #6c757d;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.5s;
        }
        
        .btn-cancelar-modal:hover {
            background-color: #5a6268;
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <br><br>
    <div class="container">
        <h1>CONSULTA DE TRASLADOS</h1>
        
        <?php echo $mensaje; ?>
                
        <form action="" method="post" id="searchForm">
            <div align="center" class="div1">
                <div class="form-group">
                    <label><strong>C.I. DEL RESPONSABLE</strong></label>
                    <select name="cedula" id="cedula">
                        <option value="">---</option>
                        <?php foreach ($responsables as $responsable): ?>
                            <option value="<?php echo htmlspecialchars($responsable['cedula']); ?>" 
                                    <?php echo (isset($_POST['cedula']) && $_POST['cedula'] == $responsable['cedula']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($responsable['cedula'] . ' - ' . ($responsable['nombre'] ?? '')); ?>
                            </option>
                        <?php endforeach; ?>  
                    </select>
                </div>
                <br><br>
                <div class="form-group">
                    <label><strong>CÓDIGO DE BIEN</strong></label>
                    <select name="codigo_bien" id="codigo_bien">
                        <option value="">---</option>
                        <?php foreach ($bienes as $bien): ?>
                            <option value="<?php echo htmlspecialchars($bien['codigo_bien']); ?>" 
                                    <?php echo (isset($_POST['codigo_bien']) && $_POST['codigo_bien'] == $bien['codigo_bien']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($bien['codigo_bien'] . ' - ' . ($bien['descripcion'] ?? '')); ?>
                            </option>
                        <?php endforeach; ?>  
                    </select>
                </div>
            </div>
            <br><br>
            <center>
                <input type="button" name="cancelar" value="CANCELAR" class="btn-submit" onclick="confirmarCancelar()">
                <input type="submit" name="button" id="button" value="BUSCAR" class="btn-submit">
            </center>
        </form>
        
        <?php if (!empty($resultados)): ?>
            <hr style="margin: 30px 0;">
            <h2 style="color: #003399;">HISTORIAL DE TRASLADOS</h2>
            
            <div class="info-box">
                <?php if ($tipo_busqueda == 'responsable'): ?>
                    <strong>Filtrado por Responsable:</strong> <?php echo htmlspecialchars($_POST['cedula']); ?><br>
                    <small>Mostrando traslados donde fue <span class="badge badge-origen">origen</span> o <span class="badge badge-destino">destino</span></small>
                <?php elseif ($tipo_busqueda == 'bien'): ?>
                    <strong>Filtrado por Código de Bien:</strong> <?php echo htmlspecialchars($_POST['codigo_bien']); ?><br>
                    <small>Mostrando todo el historial del bien</small>
                <?php elseif ($tipo_busqueda == 'ambos'): ?>
                    <strong>Filtrado por Responsable y Bien:</strong><br>
                    <strong>C.I.:</strong> <?php echo htmlspecialchars($_POST['cedula']); ?><br>
                    <strong>Código:</strong> <?php echo htmlspecialchars($_POST['codigo_bien']); ?><br>
                <?php endif; ?>
                <strong>Total de traslados:</strong> <?php echo count($resultados); ?>
            </div>
            <br>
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
                        <th>Autorización</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $contador = 1; ?>
                    <?php foreach ($resultados as $traslado): ?>
                    <tr>
                        <td><?php echo $contador++; ?></td>
                        <td><?php echo htmlspecialchars($traslado['fecha_traslado'] ?? 'N/A'); ?></td>
                        <td><strong><?php echo htmlspecialchars($traslado['codigo_bien'] ?? 'N/A'); ?></strong></td>
                        <td><?php echo htmlspecialchars($traslado['descripcion'] ?? 'N/A'); ?></td>
                        <td class="responsable-anterior">
                            <?php echo htmlspecialchars($traslado['cedula_resp_anterior'] . ' - ' . ($traslado['nombre_anterior']) ?? 'N/A'); ?>
                            <?php if (!empty($traslado['cedula_resp_anterior']) && isset($_POST['cedula']) && $traslado['cedula_resp_anterior'] == $_POST['cedula']): ?>
                                <br><span class="badge badge-origen">ORIGEN</span>
                            <?php endif; ?>
                        </td>
                        <td class="responsable-anterior">
                            <?php echo htmlspecialchars($traslado['dep_anterior'] ?? 'N/A'); ?>
                            <br><small><?php echo htmlspecialchars($traslado['nombre_dep_anterior'] ?? ''); ?></small>
                        </td>
                        <td class="responsable-nuevo">
                            <?php echo htmlspecialchars($traslado['cedula_nuevo_resp'] . ' - ' . ($traslado['nombre_nuevo']) ?? 'N/A'); ?>
                            <?php if (!empty($traslado['cedula_nuevo_resp']) && isset($_POST['cedula']) && $traslado['cedula_nuevo_resp'] == $_POST['cedula']): ?>
                                <br><span class="badge badge-destino">DESTINO</span>
                            <?php endif; ?>
                        </td>
                        <td class="responsable-nuevo">
                            <?php echo htmlspecialchars($traslado['nuevo_dep'] ?? 'N/A'); ?>
                            <br><small><?php echo htmlspecialchars($traslado['nombre_nuevo_dep'] ?? ''); ?></small>
                        </td>
                        <!-- CELDA DE AUTORIZACIÓN -->
                        <td>
                            <?php if(!empty($traslado['archivo_autorizacion']) && file_exists($traslado['archivo_autorizacion'])): ?>
                                <!-- SI HAY ARCHIVO: Mostrar botón Ver PDF -->
                                <a href="ver_pdf.php?archivo=<?php echo urlencode($traslado['archivo_autorizacion']); ?>" 
                                   target="_blank" 
                                   class="btn-pdf-ver">
                                    📄 Ver PDF
                                </a>
                            <?php else: ?>
                                <!-- SI NO HAY ARCHIVO: Mostrar botón para subir PDF firmado -->
                                <button onclick="abrirModal('<?php echo $traslado['id']; ?>')" class="btn-pdf-subir">
                                    📎 Adjuntar PDF Firmado
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <br>
        <center>
            <a href="home_bien.php"><button class="btn-regresar">⬅ Volver al Inicio</button></a>
            <a href="reporte_traslados_mes.php"><button class="btn-submit">REPORTE POR MES</button></a>
        </center>
    </div>
    
    <!-- MODAL PARA SUBIR PDF FIRMADO -->
    <div id="modalSubirPDF" class="modal">
        <div class="modal-contenido">
            <h3>📎 Adjuntar PDF Firmado y Sellado</h3>
            <form action="" method="post" enctype="multipart/form-data" id="formSubirPDF">
                <input type="hidden" name="id_traslado" id="id_traslado_modal">
                <input type="hidden" name="subir_pdf" value="1">
                
                <p style="margin: 10px 0; font-size: 14px; color: #555; text-align: center;">
                    Seleccione el archivo PDF que contiene la autorización firmada y sellada.
                </p>
                
                <input type="file" name="archivo_firmado" id="archivo_firmado_input" accept=".pdf" required 
                       onchange="mostrarVistaPrevia(this)">
                
                <!-- Información del archivo seleccionado -->
                <div id="archivo_info_detallada" class="archivo-info-detallada" style="display: none;"></div>
                
                <!-- Vista previa del PDF -->
                <div id="vista_previa_container" class="vista-previa-container">
                    <div class="vista-previa-header">
                        <span>📄 Vista Previa del PDF</span>
                        <button type="button" class="btn-cerrar-preview" onclick="cerrarVistaPrevia()" title="Cerrar vista previa">✕</button>
                    </div>
                    <iframe id="vista_previa_iframe" class="vista-previa-pdf"></iframe>
                </div>
                
                <!-- Mensajes de error -->
                <div id="error_archivo" style="display: none; margin: 10px 0; color: #dc3545; font-size: 13px; text-align: center;"></div>
                
                <p class="file-info">Formato PDF. Tamaño máximo: 5MB</p>
                
                <div class="botones-modal">
                    <button type="submit" class="btn-submit" id="btnSubirArchivo" disabled>
                        📤 Subir PDF
                    </button>
                    <button type="button" class="btn-cancelar-modal" onclick="cerrarModal()">
                        ❌ Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function confirmarCancelar() {
            if(confirm('¿Está seguro que desea cancelar la búsqueda?')) {
                window.location.href = 'consulta_traslado.php';
            }
        }
        
        // Variables para almacenar la URL del objeto
        let urlObjetoPDF = null;
        
        // Funciones para el modal
        function abrirModal(idTraslado) {
            document.getElementById('id_traslado_modal').value = idTraslado;
            document.getElementById('modalSubirPDF').style.display = 'block';
            
            // Resetear el formulario y la vista previa
            resetearFormulario();
        }
        
        function cerrarModal() {
            document.getElementById('modalSubirPDF').style.display = 'none';
            limpiarURLPDF();
            resetearFormulario();
        }
        
        function limpiarURLPDF() {
            if (urlObjetoPDF) {
                URL.revokeObjectURL(urlObjetoPDF);
                urlObjetoPDF = null;
            }
        }
        
        function resetearFormulario() {
            document.getElementById('formSubirPDF').reset();
            document.getElementById('btnSubirArchivo').disabled = true;
            document.getElementById('vista_previa_container').style.display = 'none';
            document.getElementById('archivo_info_detallada').style.display = 'none';
            document.getElementById('error_archivo').style.display = 'none';
            document.getElementById('vista_previa_iframe').src = '';
        }
        
        function cerrarVistaPrevia() {
            document.getElementById('vista_previa_container').style.display = 'none';
            document.getElementById('vista_previa_iframe').src = '';
            limpiarURLPDF();
        }
        
        // Cerrar modal si se hace clic fuera de él
        window.onclick = function(event) {
            const modal = document.getElementById('modalSubirPDF');
            if (event.target == modal) {
                cerrarModal();
            }
        }
        
        // Función para mostrar vista previa del PDF
        function mostrarVistaPrevia(input) {
            const file = input.files[0];
            const vistaContainer = document.getElementById('vista_previa_container');
            const vistaIframe = document.getElementById('vista_previa_iframe');
            const infoDetallada = document.getElementById('archivo_info_detallada');
            const errorDiv = document.getElementById('error_archivo');
            const btnSubir = document.getElementById('btnSubirArchivo');
            
            // Ocultar elementos previos
            vistaContainer.style.display = 'none';
            infoDetallada.style.display = 'none';
            errorDiv.style.display = 'none';
            btnSubir.disabled = true;
            
            // Limpiar URL anterior
            limpiarURLPDF();
            
            if (file) {
                // Validar tipo de archivo
                if (file.type !== 'application/pdf') {
                    errorDiv.innerHTML = '❌ Error: El archivo seleccionado no es un PDF válido.';
                    errorDiv.style.display = 'block';
                    input.value = '';
                    return;
                }
                
                // Validar tamaño (5MB = 5242880 bytes)
                if (file.size > 5242880) {
                    errorDiv.innerHTML = '❌ Error: El archivo es demasiado grande. Tamaño máximo: 5MB.';
                    errorDiv.style.display = 'block';
                    input.value = '';
                    return;
                }
                
                // Mostrar información detallada del archivo
                const tamanioKB = (file.size / 1024).toFixed(2);
                const tamanioMB = (file.size / (1024 * 1024)).toFixed(2);
                const fechaModificacion = new Date(file.lastModified).toLocaleString('es-VE');
                
                infoDetallada.innerHTML = `
                    <strong>📋 Información del archivo:</strong><br>
                    <span>📁 Nombre: ${file.name}</span><br>
                    <span>📏 Tamaño: ${tamanioKB} KB (${tamanioMB} MB)</span><br>
                    <span>📅 Última modificación: ${fechaModificacion}</span>
                `;
                infoDetallada.style.display = 'block';
                
                // Crear URL del objeto para vista previa
                urlObjetoPDF = URL.createObjectURL(file);
                vistaIframe.src = urlObjetoPDF;
                vistaContainer.style.display = 'block';
                
                // Habilitar botón de subir
                btnSubir.disabled = false;
                
                // Scroll suave hacia la vista previa
                setTimeout(() => {
                    vistaContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 300);
            }
        }
        
        // Confirmar antes de subir
        document.getElementById('formSubirPDF').addEventListener('submit', function(e) {
            if(!confirm('¿Está seguro de subir este PDF como autorización firmada?')) {
                e.preventDefault();
            } else {
                // Mostrar indicador de carga
                const btnSubir = document.getElementById('btnSubirArchivo');
                btnSubir.disabled = true;
                btnSubir.textContent = '⏳ Subiendo...';
            }
        });
        
        // Cerrar modal con tecla ESC
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modal = document.getElementById('modalSubirPDF');
                if (modal.style.display === 'block') {
                    cerrarModal();
                }
            }
        });
    </script>
</body> 
</html>
<?php
$conn->close();
ob_end_flush();
?>