<?php
session_start(); // La sesión debe iniciarse AL PRINCIPIO

$servername = "localhost";
$username = "root";
$password = "123456";
$database = "bienes_plandes2a";

// Crear Conexión
$conn = new mysqli($servername, $username, $password, $database);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión Fallida: " . $conn->connect_error);
}

// Función para verificar contraseña en cualquier formato (MD5 o password_hash)
function verificarContrasena($password, $hashAlmacenado) {
    // 1. Verificar si es hash de password_hash()
    if (password_verify($password, $hashAlmacenado)) {
        return true;
    }
    
    // 2. Verificar si es MD5 (para compatibilidad con contraseñas antiguas)
    if (md5($password) === $hashAlmacenado) {
        return true;
    }
    
    return false;
}

if (isset($_POST['button'])) {
    $txtname = trim($_POST['name']); // Eliminar espacios en blanco
    $txtpassword = $_POST['password']; // NO aplicar MD5 aquí
    
    // Validaciones básicas
    if (empty($txtname) || empty($txtpassword)) {
        $error = "Por favor, ingrese usuario y contraseña.";
    } else {
        // USAR SENTENCIA PREPARADA para evitar INYECCIÓN SQL
        $sql = "SELECT * FROM usuarios WHERE name = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $txtname);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            // Verificar contraseña usando la función híbrida
            if (verificarContrasena($txtpassword, $user['password'])) {
                
                // Si la contraseña actual está en MD5, actualizarla automáticamente
                if (strlen($user['password']) === 32 && ctype_xdigit($user['password'])) {
                    $nuevoHash = password_hash($txtpassword, PASSWORD_DEFAULT);
                    $updateSql = "UPDATE usuarios SET password = ? WHERE id = ?";
                    $updateStmt = $conn->prepare($updateSql);
                    $updateStmt->bind_param("si", $nuevoHash, $user['id']);
                    $updateStmt->execute();
                    $updateStmt->close();
                    // Opcional: Puedes registrar que se migró la contraseña
                }
                
                // Iniciar sesión correctamente
                $_SESSION['admin'] = $user['id']; // Guardar ID, no el nombre
                $_SESSION['admin_name'] = $user['name']; // Opcional: guardar nombre también
                
                header("Location: home_bien.php");
                exit();
            } else {
                $error = "Contraseña incorrecta.";
            }
        } else {
            $error = "Usuario no encontrado.";
        }
        $stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio de Sesión</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            position: relative;
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
        }
        
        /* Pseudo-elemento para la imagen de fondo difuminada */
        body::before {
            content: "";
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('img_edificio_administrativo.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            filter: blur(3px);
            z-index: -1;
        }

        /* Estilos del header mejorado */
        .header {
            background: linear-gradient(135deg, #000000 0%, #00183e 100%);
            padding: 5px 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
            position: relative;
            z-index: 1;
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .logo1 {
            width: 178px;
            height: 96px; 
            background: linear-gradient(145deg, #ffffff, #f0f0f0);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 0px solid rgba(255,255,255,0.1);
            border-radius: 20px;
        }

        .logo1:hover {
            transform: scale(1.05);
            box-shadow: 0 12px 24px rgba(0,0,0,0.3);
            border-color: rgba(255,255,255,0.3);
        }

        .logo1 img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
            border-radius: 20px;
        }

        .logo2 {
            width: 180px;
            height: 98px;
            border-radius: 20px;
            background: linear-gradient(145deg, #ffffff, #f0f0f0);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 0px solid rgba(255,255,255,0.1);
        }

        .logo2:hover {
            transform: scale(1.05);
            box-shadow: 0 12px 24px rgba(0,0,0,0.3);
            border-color: rgba(255,255,255,0.3);
        }

        .logo2 img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
            border-radius: 20px;
        }

        .titulo {
            color: white;
            font-size: 24px;
            font-weight: bold;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            letter-spacing: 1px;
        }

        /* Estilos del formulario */
        .container {
            max-width: 600px;
            margin: 50px auto;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            padding: 30px;
            background-color: rgba(211, 220, 242, 0.9);
            backdrop-filter: blur(2px);
        }
        
        .div1 {
            background-color: #d3dcf2;
            padding: 40px 60px 60px 60px;
            border-radius: 10px;
            background-color: rgba(211, 220, 242, 0.9);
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
        input[type="password"],
        select {
            width: 350px;
            height: 50px;
            padding: 15px;
            border: 1px solid #b3b6ba;
            border-radius: 50px;
            font-size: 16px;
            transition: border 0.3s;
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

        .required::after {
            content: " *";
            color: #e74c3c;
        }

        /* Responsive combinado */
        @media (max-width: 768px) {
            .header {
                padding: 10px 20px;
                flex-direction: column;
                gap: 15px;
            }
            
            .logo1, .logo2 {
                width: 140px;
                height: 76px;
            }
            
            .titulo {
                font-size: 20px;
            }
        }

        @media (max-width: 600px) {
            .container {
                padding: 15px;
                margin: 30px auto;
            }
            
            input[type="text"],
            input[type="password"],
            select {
                width: 100%;
            }
            
            h1 {
                font-size: 24px;
            }
            
            .logo1, .logo2 {
                width: 120px;
                height: 65px;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo-container">
            <!-- Logo izquierdo -->
            <div class="logo1">
                <img src="ULA_negro2.jpg" alt="Logo Universidad" title="Logo Universidad">
            </div>
        </div>

        <div class="logo-container">
            <!-- Título central (opcional) -->
            <!-- <div class="titulo">MI SITIO WEB</div> -->
        </div>

        <div class="logo-container">
            <!-- Logo derecho -->
            <div class="logo2">
                <img src="PLANDES_1.jpg" alt="Logo Plan" title="Logo Plan Desarrollo">
            </div>
        </div>
    </header>
    
    <div class="container">
        <h1>Inicio de Sesión</h1>
                
        <form action="login_bienes.php" method="post">
            <div align="center" class="div1">
                <em><strong><label></label></strong></em>
                <input name="name" type="text" id="usuario" placeholder=" Usuario" required>
                <br>
                <br>
                <em><strong><label></label></strong></em>
                <input name="password" type="password" id="contraseña" placeholder=" Contraseña" required>
            </div>
            <br>
            <br>
            <center>
                <input type="reset" name="limpiar" id="limpiar" value="LIMPIAR" class="btn-submit">
                <input type="submit" name="button" id="button" value="ACEPTAR" class="btn-submit">
            </center>
        </form>
    </div>
</body> 
</html>