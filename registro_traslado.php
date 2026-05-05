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

$mensaje = "";
$responsables = [];
$departamentos = [];
$pdf_generado = false;
$datos_traslado = [];
$codigo_bien_global = ''; // Variable para usar en el JavaScript

// Obtener la lista de responsables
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

// Obtener la lista de departamentos
$sql_departamento = "SELECT * FROM departamentos ORDER BY id";
$result_departamento = $conn->query($sql_departamento);
if ($result_departamento && $result_departamento->num_rows > 0) {
    while ($row = $result_departamento->fetch_assoc()) {
        $departamentos[] = $row;
    }
}

// Función para convertir fecha de formato DD/MM/YYYY a texto
function fechaATexto($fecha) {
    $meses = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'
    ];
    
    $partes = explode('/', $fecha);
    if(count($partes) == 3) {
        $dia = $partes[0];
        $mes = (int)$partes[1];
        $anio = $partes[2];
        
        if($mes >= 1 && $mes <= 12) {
            return $dia . ' días del mes de ' . $meses[$mes] . ' de ' . $anio;
        }
    }
    
    // Si hay error en el formato, usar fecha actual
    $dia = date('d');
    $mes = (int)date('m');
    $anio = date('Y');
    return $dia . ' días del mes de ' . $meses[$mes] . ' de ' . $anio;
}

if(isset($_POST['button'])) {
    
    // Recolección de variables
    $codigo_bien = $conn->real_escape_string($_POST['codigo_bien']);
    $cedula_resp_ant = $conn->real_escape_string($_POST['cedula_resp_ant']);
    $dep_anterior = $conn->real_escape_string($_POST['departamento_anterior']);
    $cedula = $conn->real_escape_string($_POST['cedula']);
    $departamento = $conn->real_escape_string($_POST['departamento']);
    $fecha = $conn->real_escape_string($_POST['fecha']);
    
    // Guardar para usar en JavaScript
    $codigo_bien_global = $codigo_bien;
    
    // PRIMERO: Actualizar la tabla bienes
    $sqlupdate = "UPDATE bienes 
                  SET cedula = '$cedula', 
                      departamento = '$departamento'
                  WHERE codigo_bien = '$codigo_bien'";
    
    if($conn->query($sqlupdate) === TRUE) {
        // SEGUNDO: Insertar en la tabla traslados
        $sqlinsert = "INSERT INTO traslados (
                        codigo_bien, 
                        cedula_resp_anterior, 
                        dep_anterior, 
                        cedula_nuevo_resp, 
                        nuevo_dep, 
                        fecha_traslado,
                        archivo_autorizacion
                    ) VALUES (
                        '$codigo_bien', 
                        '$cedula_resp_ant', 
                        '$dep_anterior', 
                        '$cedula', 
                        '$departamento', 
                        '$fecha',
                        NULL
                    )";
        
        if($conn->query($sqlinsert) === TRUE) {
            // Obtener el ID del traslado insertado
            $id_traslado = $conn->insert_id;
            
            // OBTENER INFORMACIÓN ADICIONAL PARA EL PDF
            // Obtener descripción del bien
            $sql_bien = "SELECT descripcion FROM bienes WHERE codigo_bien = '$codigo_bien'";
            $result_bien = $conn->query($sql_bien);
            $bien = $result_bien->fetch_assoc();
            
            // Obtener datos del responsable anterior
            $sql_resp_ant = "SELECT * FROM responsables WHERE cedula = '$cedula_resp_ant'";
            $result_resp_ant = $conn->query($sql_resp_ant);
            $resp_ant = $result_resp_ant->fetch_assoc();
            
            // Obtener datos del nuevo responsable
            $sql_resp_nuevo = "SELECT * FROM responsables WHERE cedula = '$cedula'";
            $result_resp_nuevo = $conn->query($sql_resp_nuevo);
            $resp_nuevo = $result_resp_nuevo->fetch_assoc();
            
            // Preparar datos para el PDF
            $datos_traslado = [
                'id_traslado' => $id_traslado,
                'codigo_bien' => $codigo_bien,
                'descripcion' => $bien['descripcion'] ?? 'No especificada',
                'dep_anterior' => $dep_anterior,
                'departamento' => $departamento,
                'fecha' => $fecha,
                'fecha_texto' => fechaATexto($fecha),
                'resp_ant_nombre' => $resp_ant['nombre'] ?? 'No disponible',
                'resp_ant_cedula' => $resp_ant['cedula'] ?? 'No disponible',
                'resp_ant_cargo' => $resp_ant['cargo'] ?? 'No especificado',
                'resp_nuevo_nombre' => $resp_nuevo['nombre'] ?? 'No disponible',
                'resp_nuevo_cedula' => $resp_nuevo['cedula'] ?? 'No disponible',
                'resp_nuevo_cargo' => $resp_nuevo['cargo'] ?? 'No especificado'
            ];
            
            // Activar la bandera para mostrar el PDF
            $pdf_generado = true;
            
            $mensaje = '<div style="background-color:#d4edda; color:#155724; padding:12px; margin:15px 0; border-radius:5px; text-align:center; font-weight:bold;">
                        ✅ Traslado registrado exitosamente. Por favor descargue el documento de autorización generado.
                       </div>';
                       
        } else {
            $mensaje = '<div style="background-color:#f8d7da; color:#721c24; padding:12px; margin:15px 0; border-radius:5px; text-align:center; font-weight:bold;">
                        ❌ Error al insertar el registro de traslado: ' . $conn->error . '
                       </div>';
        }
    } else {
        $mensaje = '<div style="background-color:#f8d7da; color:#721c24; padding:12px; margin:15px 0; border-radius:5px; text-align:center; font-weight:bold;">
                    ❌ Error al actualizar el bien: ' . $conn->error . '
                   </div>';
    }
}

// Cerrar conexión
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Traslado</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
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
            background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('imagen_registro1.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            filter: blur(2px);
            z-index: -1;
        }

        tr:hover {
            background-color: #d8e1ed;
            padding-left: 20px;
            padding-right: 60px;
            padding-top: 10px;
            text-align: left;
        }

        th {
            border-radius: 10px 0px 0px 10px;
            padding-left: 20px;
            padding-right: 60px;
            padding-top: 10px;
            padding-bottom: 10px; 
            text-align: left;
        }
        td {
            padding-right: 20px;
            border-radius: 0px 10px 10px 0px;
            padding-top: 10px;
            padding-bottom: 10px;
            text-align: left;
        }
        
        .table {
            padding: 40px 90px 40px 90px;
            background-color: #d3dcf2;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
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
        input[type="date"],
        select {
            width: 100%;
            padding: 5px;
            border: 1px solid #b3b6ba;
            border-radius: 5px;
            font-size: 16px;
            transition: border 0.3s;
        }

        input[type="text"]:focus,
        input[type="date"]:focus,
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

        .btn-descargar {
            margin-left: 10px;
            margin-right: 10px;
            width: 280px;
            padding: 12px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.5s;
        }

        .btn-descargar:hover {
            background-color: #218838;
            transform: scale(1.05);
        }

        .required::after {
            content: " *";
            color: #e74c3c;
        }
        
        .file-info {
            color: #666;
            font-size: 12px;
            margin-top: 5px;
        }

        @media (max-width: 600px) {
            .container {
                padding: 15px;
            }
            .table {
                padding: 15px;
            }
            h1 {
                font-size: 24px;
            }
            .btn-submit, .btn-regresar, .btn-descargar {
                width: 100%;
                margin: 5px 0;
            }
        }
        
        /* Estilos para el documento PDF */
       .documento {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            padding: 25mm 20mm 30mm 20mm;
            position: relative;
            page-break-after: always;
            font-family: Arial, sans-serif;
            font-size: 12pt;
            line-height: 1.5;
            color: #000;
        }

        /* Encabezado */
        .encabezado {
            position: absolute;
            top: 10mm;
            left: 20mm;
            right: 20mm;
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 5px;
        }

        .encabezado-texto {
            font-size: 9pt;
            color: #333;
        }

        /* Pie de página */
        .pie-pagina {
            position: absolute;
            bottom: 10mm;
            left: 20mm;
            right: 20mm;
            text-align: center;
            border-top: 2px solid #000;
            padding-top: 5px;
            font-size: 9pt;
            color: #333;
        }

        /* Contenido principal */
        .contenido {
            margin-top: 20mm;
        }

        .titulo {
            text-align: center;
            font-weight: bold;
            font-size: 14pt;
            margin-bottom: 30px;
            text-transform: uppercase;
        }

        .texto {
            text-align: justify;
            margin-bottom: 20px;
            line-height: 1.8;
        }

        .tabla-bien {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0 30px 0;
        }

        .tabla-bien th {
            border: 1px solid #000;
            border-radius: 0px;
            padding: 8px;
            text-align: center;
            font-weight: bold;
            background-color: #f0f0f0;
        }

        .tabla-bien td {
            border: 1px solid #000;
            border-radius: 0px;
            padding: 8px;
            text-align: center;
        }

        .seccion-firmas {
            margin-top: 20px;
        }

        .fila-firmas {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            gap: 20px;
        }

        .firma-columna {
            width: 48%;
        }

        .firma-titulo {
            font-weight: bold;
            text-align: left;
            margin-bottom: 15px;
            font-size: 12pt;
        }

        .linea-firma {
            text-align: left;
            margin-bottom: 5px;
            font-size: 12pt;
        }

        .firma-detalle {
            text-align: left;
            font-size: 10pt;
            margin-bottom: 3px;
        }

        .aprobacion {
            margin-top: 20px;
        }

        .aprobacion-fila {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 30px;
        }

        .vobo {
            text-align: center;
            margin-top: 20px;
        }

        @media print {
            body {
                background: white;
            }
            
            .documento {
                box-shadow: none;
                margin: 0;
                width: 100%;
                height: auto;
            }
        }
    </style>
    <script> 
        function confirmarCancelar() {
            if(confirm('¿Está seguro que desea cancelar el registro?')) {
                window.location.href = 'registro_traslado.php';
            }
        }
        
        function confirmarRegistro() {
            return confirm('¿Está seguro de registrar este traslado? Se generará automáticamente el documento de autorización.');
        }
        
        // Función para auto-llenar el campo de departamentos dependiendo del responsable seleccionado
        function autoLlenar(idSelectRes, idSelectDepto) {
            const selectRes = document.getElementById(idSelectRes);
            const selectDepto = document.getElementById(idSelectDepto);
            const opcionSeleccionada = selectRes.options[selectRes.selectedIndex];
            const deptoAsignado = opcionSeleccionada.getAttribute('data-depto');

            if (deptoAsignado) {
                selectDepto.value = deptoAsignado;
            } else {
                selectDepto.value = "";
            }
        }
        
        // Función para generar y descargar el PDF
        function descargarPDF() {
            const { jsPDF } = window.jspdf;
            const element = document.getElementById('documento_pdf');
            
            // Mostrar temporalmente el elemento para capturarlo
            element.style.display = 'block';
            
            // Pequeño retraso para asegurar que el elemento se renderice
            setTimeout(() => {
                html2canvas(element, { 
                    scale: 1.5, 
                    useCORS: true, 
                    logging: false,
                    backgroundColor: '#ffffff',
                    allowTaint: true
                }).then(function(canvas) {
                    // Ocultar el elemento nuevamente
                    element.style.display = 'none';
                    
                    // ======================== Compresión adicional
                    //Redimencionar canvas si es muy grande

                    const maxWidth = 1240;//ancho maximo en pixeles
                    if (canvas.width > maxWidth) {
                        const ratio = maxWidth / canvas.width;
                        const newCanvas = document.createElement('canvas');
                        newCanvas.width = maxWidth;
                        newCanvas.height = canvas.height * ratio;
                        const ctx = newCanvas.getContext('2d');
                        ctx.drawImage(canvas, 0, 0, newCanvas.width, newCanvas.height);
                        canvas = newCanvas;
                    }


                    const pdf = new jsPDF('p', 'mm', 'a4');
                    const pageWidth = pdf.internal.pageSize.getWidth();
                    const pageHeight = pdf.internal.pageSize.getHeight();
                    
                    // Calcular dimensiones de la imagen
                    const imgWidth = pageWidth;
                    const imgHeight = (canvas.height * imgWidth) / canvas.width;
                    
                    let heightLeft = imgHeight;
                    let position = 0;
                    
                    // Agregar primera página
                    const imgData = canvas.toDataURL('image/jpeg', 0.85);
                    pdf.addImage(imgData, 'JPEG', 0, 0, imgWidth, imgHeight);
                    heightLeft -= pageHeight;
                    
                    // Agregar páginas adicionales si es necesario
                    while (heightLeft > 0) {
                        position -= pageHeight;
                        pdf.addPage();
                        pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
                        heightLeft -= pageHeight;
                    }
                    
                    // Generar nombre de archivo
                    const fecha = new Date();
                    const fechaStr = fecha.getFullYear() + 
                                   ('0' + (fecha.getMonth() + 1)).slice(-2) + 
                                   ('0' + fecha.getDate()).slice(-2) + '_' +
                                   ('0' + fecha.getHours()).slice(-2) + 
                                   ('0' + fecha.getMinutes()).slice(-2) + 
                                   ('0' + fecha.getSeconds()).slice(-2);
                    
                    const filename = 'autorizacion_traslado_<?php echo $codigo_bien_global; ?>_' + fechaStr + '.pdf';
                    
                    // Guardar el PDF
                    pdf.save(filename);
                    
                    // Mostrar mensaje de éxito
                    alert('PDF generado exitosamente. Guarde el archivo para imprimir y firmar.');
                }).catch(function(error) {
                    console.error('Error al generar PDF:', error);
                    alert('Error al generar el PDF. Por favor, intente nuevamente.');
                    element.style.display = 'none';
                });
            }, 500);
        }
    </script>
</head>
<body>
  <br>
  <br>
  <div class="container">
    <h1>Registro de Traslado</h1>
    
    <?php if(!empty($mensaje)): ?>
        <?php echo $mensaje; ?>
    <?php endif; ?>
    
    <?php if(!$pdf_generado): ?>
        <!-- Formulario de registro -->
        <form method="post" id="form_traslado" onsubmit="return confirmarRegistro()">
            <div align="center">
                <table class="table">
                    <tr>
                        <th><em><strong><label class="required">CODIGO DE CONTROL DE BIENES ULA</label></strong></em></th>
                        <td><input name="codigo_bien" type="text" id="codigo_bien" maxlength="13" required placeholder="Ingrese el código del bien"></td>
                    </tr>
                    <tr>
                        <th><em><strong><label class="required">C.I. DEL ANTERIOR RESPONSABLE</label></strong></em></th>
                        <td>
                            <select name="cedula_resp_ant" id="responsable_ant" required onchange="autoLlenar('responsable_ant', 'depto_ant')">
                                <option value="">Seleccione responsable anterior...</option>
                                <?php foreach ($responsables as $responsable): ?>
                                    <option value="<?php echo htmlspecialchars($responsable['cedula']); ?>" 
                                            data-depto="<?php echo htmlspecialchars($responsable['nombre_depto']); ?>">
                                        <?php echo htmlspecialchars($responsable['cedula'] . ' - ' . $responsable['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>  
                            </select> 
                        </td>
                    </tr>
                    <tr>
                        <th><em><strong><label class="required">ANTERIOR UBICACION</label></strong></em></th>
                        <td>
                            <select name="departamento_anterior" id="depto_ant" required>
                                <option value="">Seleccione ubicación anterior...</option>
                                <?php foreach ($departamentos as $depto): ?>
                                    <option value="<?php echo htmlspecialchars($depto['nombre']); ?>">
                                        <?php echo htmlspecialchars($depto['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>      
                            </select> 
                        </td>        
                    </tr>
                    <tr>
                        <th><em><strong><label class="required">C.I. DEL NUEVO RESPONSABLE</label></strong></em></th>
                        <td>
                            <select name="cedula" id="responsable_nuevo" required onchange="autoLlenar('responsable_nuevo', 'depto_nuevo')">
                                <option value="">Seleccione nuevo responsable...</option>
                                <?php foreach ($responsables as $responsable): ?>
                                    <option value="<?php echo htmlspecialchars($responsable['cedula']); ?>" 
                                            data-depto="<?php echo htmlspecialchars($responsable['nombre_depto']); ?>">
                                        <?php echo htmlspecialchars($responsable['cedula'] . ' - ' . $responsable['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>  
                            </select> 
                        </td>
                    </tr>
                    <tr>
                        <th><em><strong><label class="required">NUEVA UBICACION</label></strong></em></th>
                        <td>
                            <select name="departamento" id="depto_nuevo" required>
                                <option value="">Seleccione nueva ubicación...</option>
                                <?php foreach ($departamentos as $depto): ?>
                                    <option value="<?php echo htmlspecialchars($depto['nombre']); ?>">
                                        <?php echo htmlspecialchars($depto['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>      
                            </select> 
                        </td>        
                    </tr>
                    <tr>
                        <th><em><strong><label class="required">FECHA DE TRASLADO</label></strong></em></th>
                        <td><input name="fecha" type="text" id="fecha" maxlength="10" placeholder="DD/MM/AAAA" required></td>
                    </tr>
                </table>
            </div>
            <br>
            <br>
            <center>
                <input type="button" name="cancelar" value="CANCELAR" class="btn-submit" onclick="confirmarCancelar()">
                <input type="submit" name="button" id="button" value="ACEPTAR" class="btn-submit">
            </center>
        </form>
        
    <?php else: ?>
        <!-- Mostrar información del traslado y botón de descarga -->
        <div class="info-traslado">
            <h3 style="color: #003399; margin-bottom: 10px;">Resumen del Traslado</h3>
            <p><strong>Bien:</strong> <?php echo htmlspecialchars($datos_traslado['codigo_bien']); ?> - <?php echo htmlspecialchars($datos_traslado['descripcion']); ?></p>
            <p><strong>De:</strong> <?php echo htmlspecialchars($datos_traslado['resp_ant_nombre']); ?> (<?php echo htmlspecialchars($datos_traslado['dep_anterior']); ?>)</p>
            <p><strong>Para:</strong> <?php echo htmlspecialchars($datos_traslado['resp_nuevo_nombre']); ?> (<?php echo htmlspecialchars($datos_traslado['departamento']); ?>)</p>
            <p><strong>Fecha:</strong> <?php echo htmlspecialchars($datos_traslado['fecha']); ?></p>
        </div>
        
        <div id="descarga_container" style="display: block;">
            <h3>Documento de Autorización Generado</h3>
            <p>El traslado ha sido registrado exitosamente. Descargue el documento de autorización para imprimir y firmar.</p>
            <br>
            <small style="color: #666;">El PDF incluye todos los datos del traslado y los espacios para firmas.</small>
        </div>
        
        <!-- Documento HTML que se convertirá a PDF (oculto) -->
        <div class="documento" id="documento_pdf">
        <!-- Encabezado -->
        <div class="encabezado">
            <div class="encabezado-texto">
                <img src="encabezado.png">
            </div>
        </div>

        <!-- Pie de página -->
        <div class="pie-pagina">
            <div class="pie-pagina-texto">
                
Avenida Tulio Febres Cordero. Edificio Administrativo<br>
Mérida 5101, Venezuela. Telf.: (58-0274) 240 2641. Fax (58-0274) 240 2640

            </div>
        </div>

        <!-- Contenido principal -->
        <div class="contenido">
            <div class="titulo">AUTORIZACIÓN DE TRASLADO</div>
            
            <div class="texto">
                Por medio de la presente hacemos constar que hemos trasladado desde el 
                <strong><?php echo htmlspecialchars($datos_traslado['dep_anterior']); ?></strong> 
                a la <strong><?php echo htmlspecialchars($datos_traslado['departamento']); ?></strong> 
                de PLANDES de la Universidad de Los Andes, los bienes que se detallan a continuación:
            </div>
            
            <table class="tabla-bien">
                <thead>
                    <tr>
                        <th>DESCRIPCIÓN</th>
                        <th>Nº DE INVENTARIO CONTROL DE BIENES</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?php echo htmlspecialchars($datos_traslado['descripcion']); ?></td>
                        <td><?php echo htmlspecialchars($datos_traslado['codigo_bien']); ?></td>
                    </tr>
                </tbody>
            </table>
            
            <div class="texto">
                En fe de estar conforme con todo lo anteriormente expuesto, firmamos la presente 
                constancia por triplicado y a un mismo tenor, en la ciudad de Mérida a los 
                20 días del mes abril de 2026.
            </div>
            
            <div class="seccion-firmas">
                <div class="fila-firmas">
                    <div class="firma-columna">
                        <div class="firma-titulo">Entrega:</div>
                        <br>
                        <div class="linea-firma">_________________________________</div>
                        <div class="firma-detalle"><strong>Responsable de Uso:</strong></div>
                        <div class="firma-detalle"><?php echo htmlspecialchars($datos_traslado['resp_ant_nombre']); ?></div>
                        <div class="firma-detalle">C.I.V- <?php echo htmlspecialchars($datos_traslado['resp_ant_cedula']); ?></div>
                        <div class="firma-detalle">Cargo: <?php echo htmlspecialchars($datos_traslado['resp_ant_cargo']); ?></div>
                    </div>
                    
                    <div class="firma-columna">
                        <div class="firma-titulo">Recibe:</div>
                        <br>
                        <div class="linea-firma">_________________________________</div>
                        <div class="firma-detalle"><strong>Asignado a:</strong></div>
                        <div class="firma-detalle"><?php echo htmlspecialchars($datos_traslado['resp_nuevo_nombre']); ?></div>
                        <div class="firma-detalle">C.I. V <?php echo htmlspecialchars($datos_traslado['resp_nuevo_cedula']); ?></div>
                        <div class="firma-detalle">Cargo: <?php echo htmlspecialchars($datos_traslado['resp_nuevo_cargo']); ?></div>
                    </div>
                </div>
                <br>
                <div class="aprobacion">
                    <div class="aprobacion-fila">
                        <div class="firma-columna">
                            <div class="linea-firma">_________________________________</div>
                            <div class="firma-detalle"><strong>Econ. Alberto A. Camacaro Z.</strong></div>
                            <div class="firma-detalle">Administrador (E) de PLANDES</div>
                        </div>
                        
                        <div class="firma-columna">
                            <div class="linea-firma">_________________________________</div>
                            <div class="firma-detalle"><strong>Econ. María Eugenia Urdaneta de H.</strong></div>
                            <div class="firma-detalle">Directora (E) de PLANDES</div>
                        </div>
                    </div>
                </div>
                
                <div class="vobo">
                    <div class="linea-firma">_________________________________</div>
                    <div class="firma-detalle"><strong>T.S.U. Daniel González</strong></div>
                    <div class="firma-detalle">VºBº Oficina Central de Bienes</div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <br>
    <center>
        <a href="home_bien.php"><button class="btn-regresar">⬅ Volver al Inicio</button></a>
        <?php if($pdf_generado): ?>
            <button onclick="descargarPDF()" class="btn-descargar" style="margin-top: 10px;">
                📥 Descargar Autorización PDF
            </button>
        <?php endif; ?>
    </center>
  </div>
</body> 
</html>
<?php
ob_end_flush();
?>