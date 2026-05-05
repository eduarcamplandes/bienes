# Bienes PLANDES - Sistema de Gestión de Bienes

## Tipo de Proyecto
Aplicación PHP/MySQL legacy (sin build system moderno).

## Requisitos
- PHP 7.3+
- MySQL/MariaDB
- Servidor web (Apache/Nginx/XAMPP)

## Configuración
1. Importar `bienes_plandes2a (6).sql` a MySQL
2. Credenciales (hardcodeadas en PHP): `root` / `123456` / `bienes_plandes2a`
3. Servir desde raíz del proyecto

## Archivos Principales
- `login_bienes.php` - Autenticación (entry point)
- `home_bien.php` - Dashboard principal
- `registro_bien.php` - Registrar bien
- `consulta_bien.php` - Consultar bienes
- `registro_traslado.php` - Registrar traslado
- `consulta_traslado.php` - Consultar traslados
- `reporte_*.php` - Reportes varios

## Base de Datos
Tablas: `bienes`, `departamentos`, `responsables`, `traslados`, `usuarios`

## Notas
- Credenciales DB hardcodeadas (mejora sugerida)
- `bienes_v3/bienes_v3.zip` - Backup/comprimido