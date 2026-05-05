<?php
ob_start();
session_start();
if(!isset($_SESSION['admin'])){
    ob_end_clean();
    header("Location:login_bienes.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Bienes</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #cfe0fc;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
         body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('imagen_home.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            filter: blur(2px);
            z-index: -1;
        }

        .container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
            max-width: 900px;
            width: 90%;
             background-color: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(2px);
        }

        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 20px;
            font-size: 2.5em;
        }

        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 40px;
            font-size: 1.1em;
        }

        .options-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 20px;
        }

        .option-card {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .option-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            border-color: #00183e;
        }

        .option-card img {
            font-size: 3.5em;
            margin-bottom: 20px;
            display: block;
            width: 200px;
            height: 150px;
        }

        .option-card h2 {
            color: #333;
            margin-bottom: 10px;
            font-size: 1.5em;
        }

        .option-card p {
            color: #666;
            font-size: 0.95em;
            line-height: 1.5;
        }

        .btn-regresar {
            margin-left: 10px;
            margin-right: 10px;
            width: 200px;
            padding: 10px;
            background-color: #8f0e19;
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

        @media (max-width: 600px) {
            .container {
                padding: 20px;
            }
            
            h1 {
                font-size: 2em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1> Sistema de Gestión de Bienes</h1>
        <p class="subtitle">Selecciona la operación que deseas realizar</p>
        
        <div class="options-grid">
            <!-- Opción Consultar -->
            <a href="consulta_bien.php" class="option-card consultar" onclick="handleOption('consultar')">
                <img src="lupa.png">
                <h2>Consultar Bien</h2>
                <p>Busca y consulta información detallada de bienes registrados en el sistema</p>
            </a>

            <!-- Opción Registrar -->
            <a href="registro_bien.php" class="option-card registrar" onclick="handleOption('registrar')">
                <img src="hoja.png">
                <h2>Registrar Bien</h2>
                <p>Ingresa nuevos bienes al sistema con toda su información relevante</p>
            </a>

            <!-- Opción Traslados -->
            <a href="traslados_bien.php" class="option-card traslados" onclick="handleOption('traslados')">
                <img src="flechas.png">
                <h2>Traslados</h2>
                <p>Gestiona movimientos y transferencias de bienes entre ubicaciones</p>
            </a>
        </div>

        <!-- Información adicional -->
        <div style="margin-top: 40px; text-align: center; color: #666; font-size: 0.9em; border-top: 2px solid #003399; padding-top: 20px;">
            <p>Selecciona una opción para continuar con la gestión de bienes</p>
        </div>
        <br>
        <a href="logout_bienes.php"><button class="btn-regresar">⬅ Cerrar Sesión</button></a>
        <!--<a href="cambio_password.php"><button class="btn-submit"> Cambiar Contraseña</button></a>-->
    </div>

    
</body>
</html>