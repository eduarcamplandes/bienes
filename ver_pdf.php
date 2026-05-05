<?php
session_start();
if(!isset($_SESSION['admin'])){
    header("Location:login_bienes.php");
    exit();
}

if(isset($_GET['archivo']) && !empty($_GET['archivo'])) {
    $archivo = $_GET['archivo'];
    
    // Ruta base del proyecto
    $ruta_base = __DIR__;
    
    // Construir ruta completa
    $ruta_completa = $ruta_base . DIRECTORY_SEPARATOR . $archivo;
    
    // Limpiar la ruta (resolver ../ etc)
    $ruta_completa = realpath($ruta_completa);
    
    // Verificar que la ruta sea válida y esté dentro del directorio permitido
    $directorio_permitido = realpath($ruta_base . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'autorizaciones');
    
    
    
    // Verificar que el archivo existe y es un PDF
    if(file_exists($ruta_completa)) {
        $extension = strtolower(pathinfo($ruta_completa, PATHINFO_EXTENSION));
        
        if($extension == 'pdf') {
            // Limpiar cualquier salida anterior
            if (ob_get_level()) {
                ob_end_clean();
            }
            
            // Headers para mostrar PDF en el navegador
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($ruta_completa) . '"');
            header('Content-Length: ' . filesize($ruta_completa));
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            
            // Enviar el archivo
            readfile($ruta_completa);
            exit();
        }
    }
}

// Si llega aquí, mostrar error amigable
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDF no disponible</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            background-color: #f5f5f5;
        }
        .error-container {
            text-align: center;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 400px;
        }
        .error-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }
        h2 {
            color: #333;
            margin-bottom: 10px;
        }
        p {
            color: #666;
            margin-bottom: 20px;
        }
        .btn-volver {
            display: inline-block;
            padding: 10px 20px;
            background-color: #00183e;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s;
        }
        .btn-volver:hover {
            background-color: #003366;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-icon">📄❌</div>
        <h2>Archivo no encontrado</h2>
        <p>El archivo PDF de autorización no está disponible o no existe.</p>
    </div>
</body>
</html>