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
$responsables = []; // Array para almacenar los responsables
$valor_del_slider = 0; // Valor por defecto

// Obtener la lista de responsables (cédulas)
//$sql_responsables = "SELECT cedula, nombre, id FROM responsables ORDER BY  nombre";
// Reemplaza tu bloque de consulta de responsables por este:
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

$sql_departamento = "SELECT * FROM departamentos ORder by id";
$result_departamento = $conn->query($sql_departamento);

if ($result_departamento && $result_departamento->num_rows > 0) {
    while ($row = $result_departamento->fetch_assoc()) {
        $departamentos[] = $row;
    }
}


if(isset($_POST['button'])) {
    
    
        // Recolección de variables con escapado para seguridad
        $codigo_bien = $conn->real_escape_string($_POST['codigo_bien']);
        $descripcion_generica = $conn->real_escape_string($_POST['descripcion_generica']);
        $descripcion = $conn->real_escape_string($_POST['descripcion']);
        $marca = $conn->real_escape_string($_POST['marca']);
        $modelo = $conn->real_escape_string($_POST['modelo']);
        $serial_fab = $conn->real_escape_string($_POST['serial_fab']);
        $fecha = $conn->real_escape_string($_POST['fecha']);
        $cedula = $conn->real_escape_string($_POST['cedula']);
        $departamento = $conn->real_escape_string($_POST['departamento']);
        $estado_actual = $conn->real_escape_string($_POST['estado_actual']);
        $texto_extra = $conn->real_escape_string($_POST['texto_extra']);
        $valor_del_slider = (int)$_POST['mi_slider'];

        $sqlinsert = "INSERT INTO bienes (
                    codigo_bien, descrip_gen, descripcion, marca, modelo, serial_fab, fecha_ad, cedula, departamento, estado_actual, detalle_deterioro, porcentaje_deterioro
                ) VALUES (
                    '$codigo_bien', '$descripcion_generica', '$descripcion', '$marca', '$modelo', '$serial_fab', 
                    '$fecha', '$cedula', '$departamento', '$estado_actual', '$texto_extra', '$valor_del_slider')";

        if($conn->query($sqlinsert) === TRUE) {
            $_SESSION['mensaje'] = "Bien registrado exitosamente";
            header("Location: home_bien.php");
            exit();
        } else {
            $mensaje = "Error al insertar el registro: " . $conn->error;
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
    <title>Registro de Bien</title>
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

        .campo-extra {
            display: none;
            margin-top: 10px;
            padding: 10px;
            background: #d3dcf2;
            border-radius: 10px;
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

        .required::after {
            content: " *";
            color: #e74c3c;
        }

        @media (max-width: 600px) {
            .container {
                padding: 15px;
            }
            .table {
              padding: 15px;
            }
            }
            
            h1 {
                font-size: 24px;
            }
        }
        </style>
<script> 
        function confirmarCancelar() {
            if(confirm('¿Está seguro que desea cancelar el registro?')) {
                window.location.href = 'registro_bien.php';
            }
        }
    </script>
</head>
<body>
  <br>
  <br>
  <div class="container">
    <h1>Registro de Bien</h1>
<!--<?php foreach ($responsables as $responsable): ?>
    <?php 
                            echo htmlspecialchars($responsable['cedula'] . ' - ' . $responsable['nombre'].' - '. $responsable['id']); 
                            ?> <br>
<?php endforeach; ?>-->
    <?php if(!empty($mensaje)): ?>
        <div style="color: red; margin: 10px 0;"><?php echo $mensaje; ?></div>
    <?php endif; ?>
            
    <form method="post" >
      <div align="center">
        <table class="table">
          <tr>
            <th><em><strong><label>CODIGO DE CONTROL DE BIENES ULA</label></strong></em></th>
            <td><input name="codigo_bien" type="text" id="codigo_bien" maxlength="13" required></td>
          </tr>
          <tr>
            <th><em><strong><label>DESCRIPCION GENERICA</label></strong></em></th>
            <td><select name="descripcion_generica" required>
                <option value="">---</option>
                <option value="Archivador">Archivador</option>
                <option value="Aspiradora">Aspiradora</option>
                <option value="Biblioteca">Biblioteca</option>
                <option value="Cafetera">Cafetera</option>
                <option value="Calculadora">Calculadora</option>
                <option value="Camara Fotografica">Cámara Fotográfica</option>
                <option value="Carreta">Carreta</option>
                <option value="Computador Portatil">Computador Portátil</option>
                <option value="Control Remoto">Control Remoto</option>
                <option value="Corneta">Corneta</option>
                <option value="CPU">CPU</option>
                <option value="Encuadernadora">Encuadernadora</option>
                <option value="Enfriador de Agua">Enfriador de Agua</option>
                <option value="Equipo Archimovil">Equipo Archimovil</option>
                <option value="Equipo de Sonido">Equipo de Sonido</option>
                <option value="Escalera">Escalera</option>
                <option value="Escaparate">Escaparate</option>
                <option value="Escritorio">Escritorio</option>
                <option value="Estante">Estante</option>
                <option value="Extintor de Incendios">Extintor de Incendios</option>
                <option value="Filtro para Agua">Filtro para Agua</option>
                <option value="Gabinete">Gabinete</option>
                <option value="Grabador">Grabador</option>
                <option value="Graficadores">Graficadores</option>
                <option value="Guillotina para Papel">Guillotina para Papel</option>
                <option value="Horno Microondas">Horno Microondas</option>
                <option value="Impresora">Impresora</option>
                <option value="Licuadora">Licuadora</option>
                <option value="Maquina de Escribir">Máquina de Escribir</option>
                <option value="Mesa">Mesa</option>
                <option value="Modulo de Informacion">Modulo de Información</option>
                <option value="Monitor">Monitor</option>
                <option value="Nevera">Nevera</option>
                <option value="Pantalla de Proyeccion">Pantalla de Proyección</option>
                <option value="Perchero">Perchero</option>
                <option value="Pizarron Acrilico">Pizarrón Acrilico</option>
                <option value="Planera">Planera</option>
                <option value="Porta Diskette">Porta Diskette</option>
                <option value="Regleta">Regleta</option>
                <option value="Regulador">Regulador</option>
                <option value="Ropero">Ropero</option>
                <option value="Sacapunta">Sacapunta</option>
                <option value="Silla">Silla</option>
                <option value="Teclado">Teclado</option>
                <option value="Telecopiadora">Telecopiadora</option>
                <option value="Telefonera">Telefonera</option>
                <option value="telefono">Teléfono</option>
                <option value="Televisor">Televisor</option>
                <option value="Tobo">Tobo</option>
                <option value="UPS">UPS</option>
                <option value="Video Beam">Video Beam</option>
            </select> </td>
          </tr>
          <tr>
            <th><em><strong><label>DESCRIPCION</label></strong></em></th>
            <td><input name="descripcion" type="text" id="descripcion" required=""></td>
          </tr>
          <tr>
            <th><em><strong><label>MARCA</label></strong></em></th>
            <td><input name="marca" type="text" id="marca" placeholder="n/d" required=""></td>
          </tr>
          <tr>
            <th><em><label>MODELO</label></em></th>
            <td><input name="modelo" type="text" id="modelo" placeholder="n/d" required=""></td>
          </tr>
          <tr>
            <th><em><strong><label>SERIAL DE FABRICANTE</label></strong></em></th>
            <td><input name="serial_fab" type="text" id="serial_fab" placeholder="s/s" required=""></td>
          </tr>
          <tr>
            <th><em><strong><label>FECHA DE ADQUISICION</label></strong></em></th>
            <td><input name="fecha" type="text" id="fecha" maxlength="10" placeholder="DD/MM/AAAA" required=""></td>
          </tr>
          <tr>
            <th><em><strong><label>C.I. DEL RESPONSABLE</label></strong></em></th>
              <td>
                <select name="cedula" id="responsable_select" required onchange="autoLlenarDepartamento()">
                    <option value="">---</option>
                    <?php foreach ($responsables as $responsable): ?>
                        <option value="<?php echo htmlspecialchars($responsable['cedula']); ?>" 
                                data-depto="<?php echo htmlspecialchars($responsable['nombre_depto']); ?>"
                                <?php echo (isset($_POST['cedula']) && $_POST['cedula'] == $responsable['cedula']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($responsable['cedula'] . ' - ' . ($responsable['nombre'] ?? '')); ?>
                        </option>
                    <?php endforeach; ?>  
                </select>
              </td>
          </tr>
          <tr>
            <th><em><strong><label>UBICACION (DEPARTAMENTO)</label></strong></em></th>
            <td>
                <select name="departamento" id="departamento_select" required>
                    <option value="">---</option>
                    <?php foreach ($departamentos as $depto): ?>
                        <option value="<?php echo htmlspecialchars($depto['nombre']); ?>" 
                                <?php echo (isset($_POST['departamento']) && $_POST['departamento'] == $depto['nombre']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($depto['nombre']); ?>
                        </option>
                    <?php endforeach; ?>      
                </select> 
            </td>


                 
          </tr>
          <tr>
            <th><em><strong><label>ESTADO ACTUAL DEL BIEN</label></strong></em></th>
            <td><select name="estado_actual" id="estado_actual" required onchange="mostrarCampoExtra()">
                        <option value="">---</option>
                        <option value="operativo">Operativo</option>
                        <option value="desuso">Desuso</option>
                        <option value="deteriorado">Deteriorado</option>
                      </select></td>
          </tr>
        </table>
      </div>
      <div id="campoExtra" class="campo-extra">
            <label for="texto_extra">DETALLES DEL DETERIORO DEL BIEN</label>
            <input type="text" name="texto_extra" id="texto_extra" placeholder="Describa de forma detallada el deterioro del bien" >
            <br>
            <br>
            <label for="texto_extra">PORCENTAJE DEL DETERIORO</label>
            <input type="range" id="mi_slider" name="mi_slider" min="0" max="100" step="1" value="<?php echo $valor_del_slider; ?>">
            <!-- Podemos mostrar el valor actual del slider -->
            <span id="demo"></span>
        </div>
      <br>
      <br>
      <center>
      <input type="button" name="cancelar" value="CANCELAR" class="btn-submit" onclick="confirmarCancelar()">
      <input type="submit" name="button" id="button" value="ACEPTAR" class="btn-submit"></center>
    </form>
    <script>
        function mostrarCampoExtra() {
            const select = document.getElementById('estado_actual');
            const campoExtra = document.getElementById('campoExtra');
            
            if (select.value === 'deteriorado') {
                campoExtra.style.display = 'block';
            } else {
                campoExtra.style.display = 'none';
            }
        }

 //Pequeño script JavaScript para mostrar el valor en tiempo real 
        var slider = document.getElementById("mi_slider");
        var output = document.getElementById("demo");
        // Mostrar el valor por defecto al cargar la página
        output.innerHTML = slider.value;                                                      

        // Actualizar el valor cuando se mueve el slider
        slider.oninput = function() {
        output.innerHTML = this.value;
}

//funcion para autollenar el campo de departamentos dependiendo del responsables seleccionado
        function autoLlenarDepartamento() {
            // 1. Obtener los elementos de los selects
            const selectRes = document.getElementById('responsable_select');
            const selectDepto = document.getElementById('departamento_select');

            // 2. Obtener la opción seleccionada actualmente
            const opcionSeleccionada = selectRes.options[selectRes.selectedIndex];

            // 3. Extraer el valor del atributo data-depto que pusimos en el PHP
            const deptoAsignado = opcionSeleccionada.getAttribute('data-depto');

            // 4. Si existe un departamento asignado, seleccionarlo en el segundo combo
            if (deptoAsignado) {
                selectDepto.value = deptoAsignado;
            } else {
                selectDepto.value = ""; // Si no hay selección, resetear
            }
        }
    </script>
    <br>
<center>
        <a href="home_bien.php"><button class="btn-regresar">⬅ Volver al Inicio</button></a>
    </center>
  </div>
</body> 
</html>