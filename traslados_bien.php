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
            background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('traslados1.jpg');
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
        <h1> Traslados de Bienes</h1>
        <p class="subtitle">Selecciona la operación que deseas realizar</p>
        
        <div class="options-grid">
            <!-- Opción Consultar -->
            <a href="consulta_traslado.php" class="option-card consultar" onclick="handleOption('consultar')">
                <center><img src="lupa.png"></center>
                <h2>Consultar Traslado</h2>
                <p>Busca y consulta información detallada sobre los traslados realizados</p>
            </a>

            <!-- Opción Registrar -->
            <a href="registro_traslado.php" class="option-card registrar" onclick="handleOption('registrar')">
                <center><img src="hoja.png"></center>
                <h2>Registrar Traslado</h2>
                <p>Registra nuevos traslados con su información relevante</p>
            </a>
    </div>
    <div style="margin-top: 40px; text-align: center; color: #666; font-size: 0.9em; border-top: 1px solid #003399; padding-top: 20px;">
            <p>Selecciona una opción para continuar con la gestión de bienes</p>
        </div>
        <br>
    <a href="home_bien.php"><button class="btn-regresar">⬅ Volver al Inicio</button></a>    
</body>
</html>