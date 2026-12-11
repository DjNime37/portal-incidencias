# Registro de ejecución de pruebas

## Datos de ejecución
- **Proyecto:** `portal-incidencias`
- **Entorno:** Desarrollo local (`APP_ENV=desarrollo`)
- **Fecha de referencia:** Noviembre de 2026

## Resultados

| Caso | Estado | Observaciones / Evidencia |
|---|---|---|
| CP-01 | Pendiente | Verificar alta en `/registro.php` y hash generado con `password_hash()` |
| CP-02 | Pendiente | Comprobar rechazo ante email ya registrado |
| CP-03 | Pendiente | Comprobar redirección según rol y regeneración de ID de sesión |
| CP-04 | Pendiente | Verificar bloqueo de inicio de sesión con `activo = 0` |
| CP-05 | Pendiente | Verificar destrucción de sesión y cookie tras `POST` a `/logout.php` |
| CP-06 | Pendiente | Comprobar redirección a `/login.php` sin sesión |
| CP-07 | Pendiente | Verificar `403` al intentar ver incidencia ajena como empleado |
| CP-08 | Pendiente | Verificar `403` al solicitar `/admin/*` sin rol `administrador` |
| CP-09 | Pendiente | Verificar `403` al intentar cambiar estado sin permiso |
| CP-10 | Pendiente | Verificar creación de incidencia y fila inicial en `historial_estados` |
| CP-11 | Pendiente | Verificar inserción de comentario y salida escapada |
| CP-12 | Pendiente | Verificar actualización de estado y registro en `historial_estados` |
| CP-13 | Pendiente | Verificar asignación de técnico y trazabilidad en `historial_estados` |
| CP-14 | Pendiente | Verificar rechazo cuando falta o falla `csrf_token` |
| CP-15 | Pendiente | Verificar que cargas con etiquetas HTML/script se muestran escapadas |
| CP-16 | Pendiente | Verificar expiración tras superar `TIEMPO_INACTIVIDAD_MAX` |
| CP-17 | Pendiente | Verificar que `config/` y `app/` no son accesibles vía web |