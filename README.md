# Bienes PLANDES - Sistema de Gestión de Bienes

Aplicación PHP/MySQL para el registro, consulta y traslado de bienes institucionales.

## Requisitos

- PHP 7.3+
- MySQL / MariaDB
- Servidor web (Apache/Nginx)

## Instalación Local

1. Clonar el repositorio:
   ```bash
   git clone https://github.com/TU_USUARIO/bienes-plandes.git
   cd bienes-plandes
   ```

2. Importar la base de datos:
   ```bash
   mysql -u root -p < database/bienes_plandes.sql
   ```

3. Configurar credenciales en `config/db.php` (por defecto usa localhost/root/123456).

4. Servir desde la raíz del proyecto:
   ```bash
   php -S localhost:8000
   ```

## Despliegue en Producción (Aiven MySQL)

1. Crear servicio MySQL en [Aiven.io](https://aiven.io).

2. Importar el esquema:
   ```bash
   mysql -h <HOST> -P <PORT> -u <USER> -p defaultdb < database/bienes_plandes.sql
   ```

3. Crear `config/db.php` desde la plantilla y configurar variables de entorno:
   ```bash
   cp config/db.template.php config/db.php
   # Editar config/db.php con las credenciales reales de Aiven
   # O usar variables de entorno (recomendado):
   export APP_ENV=production
   export DB_HOST=tu-host.aivencloud.com
   export DB_PORT=24038
   export DB_USER=avnadmin
   export DB_PASS=tu-password-aiven
   export DB_NAME=defaultdb
   ```

4. El sistema detecta automáticamente el entorno y usa SSL para conectar a Aiven.

## Estructura del Proyecto

```
bienes-plandes/
├── config/
│   └── db.php              # Configuración centralizada de BD
├── database/
│   └── bienes_plandes.sql  # Esquema de base de datos
├── login_bienes.php        # Autenticación (entry point)
├── home_bien.php           # Dashboard principal
├── registro_bien.php       # Registrar bien
├── consulta_bien.php       # Consultar bienes
├── registro_traslado.php   # Registrar traslado
├── consulta_traslado.php   # Consultar traslados
├── traslados_bien.php      # Menú de traslados
├── cambio_password.php     # Cambiar contraseña
├── logout_bienes.php       # Cerrar sesión
├── ver_pdf.php             # Visualizar PDFs
├── reporte_bienes.php      # Reporte por estado
├── reporte_busqueda.php    # Reporte de búsqueda
├── reporte_bienes_dep.php  # Reporte por departamento
├── reporte_traslados_mes.php # Reporte de traslados por mes
└── uploads/
    └── autorizaciones/     # PDFs de autorización
```

## Base de Datos

Tablas principales:
- `bienes` - Inventario de bienes
- `departamentos` - Departamentos/ubicaciones
- `responsables` - Responsables de bienes
- `traslados` - Historial de traslados
- `usuarios` - Usuarios del sistema

## Seguridad

- Las credenciales de BD están centralizadas en `config/db.php`
- El archivo `.gitignore` excluye credenciales y archivos sensibles
- Se usan sentencias preparadas para prevenir inyección SQL
- Contraseñas hasheadas con `password_hash()` (migración automática desde MD5)
