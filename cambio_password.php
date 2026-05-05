<?php
session_start();

// 1. Configuración de conexión
$servername = "localhost";
$username = "root";
$password = "123456";
$database = "bienes_plandes2a";

$conn = new mysqli($servername, $username, $password, $database);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión Fallida: " . $conn->connect_error);
}

// 2. Verificar que el usuario esté logueado
if (!isset($_SESSION['admin'])) {
    die("Acceso no autorizado. Por favor, inicie sesión.");
}

// 3. Función para verificar contraseña en cualquier formato
function verificarContrasena($password, $hashAlmacenado) {
    // 1. Verificar si es hash de password_hash()
    if (password_verify($password, $hashAlmacenado)) {
        return true;
    }
    
    // 2. Verificar si es MD5
    if (md5($password) === $hashAlmacenado) {
        return true;
    }
    
    return false;
}

// 4. Procesar solo si es método POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 5. Recibir datos del formulario
    $userId     = $_SESSION['admin'];
    $currentPwd = $_POST['current_pwd'] ?? '';
    $newPwd     = $_POST['new_pwd'] ?? '';
    $confirmPwd = $_POST['confirm_pwd'] ?? '';
    
    // 6. Validaciones básicas
    if (empty($currentPwd) || empty($newPwd) || empty($confirmPwd)) {
        $mensaje = "Error: Todos los campos son obligatorios.";
        $mensaje_tipo = "error";
    }
    elseif (strlen($newPwd) < 8) {
        $mensaje = "Error: La nueva contraseña debe tener al menos 8 caracteres.";
        $mensaje_tipo = "error";
    }
    elseif ($newPwd !== $confirmPwd) {
        $mensaje = "Error: La nueva contraseña y su confirmación no coinciden.";
        $mensaje_tipo = "error";
    }
    else {
        // 7. Obtener la contraseña actual de la DB
        $sql = "SELECT password FROM usuarios WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        // 8. Verificar la contraseña actual (soporta MD5 y password_hash)
        if ($user && verificarContrasena($currentPwd, $user['password'])) {
            
            // 9. Si la contraseña actual está en MD5, actualizarla automáticamente
            if (strlen($user['password']) === 32 && ctype_xdigit($user['password'])) {
                $tempHash = password_hash($currentPwd, PASSWORD_DEFAULT);
                $tempUpdate = "UPDATE usuarios SET password = ? WHERE id = ?";
                $tempStmt = $conn->prepare($tempUpdate);
                $tempStmt->bind_param("si", $tempHash, $userId);
                $tempStmt->execute();
                $tempStmt->close();
                // Nota: No mostramos mensaje para no confundir al usuario
            }
            
            // 10. Actualizar a la nueva contraseña (siempre con password_hash)
            $newHash = password_hash($newPwd, PASSWORD_DEFAULT);
            $updateSql = "UPDATE usuarios SET password = ? WHERE id = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("si", $newHash, $userId);
            
            if ($updateStmt->execute()) {
                $mensaje = "✓ Contraseña actualizada con éxito.";
                $mensaje_tipo = "success";
            } else {
                $mensaje = "Error al actualizar: " . $updateStmt->error;
                $mensaje_tipo = "error";
            }
            
            $updateStmt->close();
            
        } else {
            $mensaje = "Error: La contraseña actual es incorrecta.";
            $mensaje_tipo = "error";
        }
    }
}

// Cerrar conexión
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cambiar Contraseña</title>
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
            background-image: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('imagen_cambio_contraseña.jpg');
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

        .mensaje {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background-color: #edd4bb;;
            color: #66370e;
            border: 1px solid #f5c6cb;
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
    <div class="container">
        <h1>Cambiar Contraseña</h1>
        
        <?php if (isset($mensaje)): ?>
            <div class="mensaje <?php echo $mensaje_tipo; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>
        
        <form action="" method="post">
            <div align="center" class="div1">
                <em><strong><label></label></strong></em>
                <input type="password" name="current_pwd" required autofocus placeholder=" Contraseña Actual">
                <br>
                <br>
                <em><strong><label></label></strong></em>
                <input type="password" name="new_pwd" required minlength="8" placeholder=" Nueva Contraseña (mín. 8 caracteres)">
                <br>
                <br>
                <em><strong><label></label></strong></em>
                <input type="password" name="confirm_pwd" required minlength="8" placeholder=" Confirmar Nueva Contraseña">
            </div>
            <br>
            <br>
            <center>
                <input type="reset" name="limpiar" id="limpiar" value="LIMPIAR" class="btn-submit">
                <input type="submit" name="button" id="button" value="Actualizar" class="btn-submit">
            </center>
        </form>
        <br>
        <center><a href="home_bien.php"><button class="btn-regresar">⬅ Volver al Inicio</button></a></center>
    </div>
</body>
</html>