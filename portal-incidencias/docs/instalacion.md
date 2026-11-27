# Guía de instalación — Portal de Incidencias

## Requisitos previos
- PHP 8.1 o superior con extensiones `pdo`, `pdo_mysql` y `mbstring`.
- Servidor web Apache 2.4 con `mod_headers` habilitado.
- MySQL 8.0 o MariaDB 10.6+ con motor `InnoDB` y juego de caracteres `utf8mb4`.

## 1. Preparar la base de datos
1. Abre el cliente SQL o phpMyAdmin y ejecuta el script `database/portal_incidencias.sql` para crear la base de datos `portal_incidencias`, las tablas y los datos iniciales.
2. Verifica que las tablas `usuarios`, `categorias`, `incidencias`, `comentarios` e `historial_estados` existan y tengan las claves foráneas activas.

## 2. Configurar entorno y conexión PDO
1. Revisa `config/entorno.php` y ajusta los valores o variables de entorno (`APP_ENV`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `TIEMPO_INACTIVIDAD_MAX`).
2. En entornos de producción, establece `APP_ENV=produccion` para mantener `display_errors = 0` y registrar errores en los logs del servidor.
3. Mantén `config/` y `app/` fuera del directorio público.

## 3. Configurar Apache (`public/` como raíz web)
Configura el `DocumentRoot` de Apache para que apunte directamente a `portal-incidencias/public`:

```apache
<VirtualHost *:80>
    ServerName portal-incidencias.local
    DocumentRoot "C:/xampp/htdocs/portal-incidencias/public"

    <Directory "C:/xampp/htdocs/portal-incidencias/public">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>