# Casos de prueba — Portal de Incidencias

## 1. Registro y autenticación

| ID | Escenario | Precondiciones | Pasos | Resultado esperado |
|---|---|---|---|---|
| CP-01 | Registro válido de empleado | Usuario no autenticado | Acceder a `/registro.php`, rellenar nombre, email válido y contraseña (>= 8 caracteres), enviar | Usuario creado con `rol = empleado` y `activo = 1`; contraseña guardada con `password_hash()` |
| CP-02 | Registro con email duplicado | Existe un usuario con el email indicado | Enviar formulario en `/registro.php` con email ya registrado | Se rechaza el alta y se muestra mensaje de error sin insertar duplicados |
| CP-03 | Login correcto y regeneración de sesión | Usuario registrado con `activo = 1` | Enviar credenciales válidas en `/login.php` | Se regenera el ID de sesión, se cargan `usuario_id`, `nombre`, `rol` y `ultima_actividad`, y se redirige según rol |
| CP-04 | Login rechazado en cuenta inactiva | Usuario con `activo = 0` | Intentar iniciar sesión con sus credenciales en `/login.php` | Se deniega el acceso y se informa de que la cuenta está desactivada |
| CP-05 | Cierre de sesión por POST + CSRF | Sesión activa | Enviar `POST` a `/logout.php` con token CSRF válido | Se limpia `$_SESSION`, se invalida la cookie de sesión y redirige a `/login.php` |

## 2. Control de acceso y autorización en servidor

| ID | Escenario | Precondiciones | Pasos | Resultado esperado |
|---|---|---|---|---|
| CP-06 | Acceso directo sin sesión | Sin sesión iniciada | Solicitar `/incidencias/listado.php` o `/admin/panel.php` | Redirección a `/login.php` |
| CP-07 | Escalada horizontal en `ver.php` | Sesión de `empleado` A | Solicitar `/incidencias/ver.php?id=<id_incidencia_de_otro>` | Respuesta `HTTP 403` y visualización de `errores/403.php` |
| CP-08 | Escalada vertical a administración | Sesión de `empleado` o `tecnico` | Solicitar `/admin/panel.php` o `/admin/usuarios.php` | Respuesta `HTTP 403` y visualización de `errores/403.php` |
| CP-09 | Cambio de estado no autorizado | Sesión de `empleado` o `tecnico` no asignado | Enviar `POST` a `/incidencias/cambiar_estado.php` | Respuesta `HTTP 403`; el estado y `historial_estados` no cambian |

## 3. Flujo de incidencias, comentarios y trazabilidad

| ID | Escenario | Precondiciones | Pasos | Resultado esperado |
|---|---|---|---|---|
| CP-10 | Alta de incidencia | Sesión de `empleado` | Completar `/incidencias/nueva.php` y enviar a `/incidencias/guardar.php` | Se crea incidencia con `estado = abierta` y se inserta registro inicial en `historial_estados` |
| CP-11 | Comentario autorizado | Usuario autorizado sobre la incidencia | Enviar `POST` a `/incidencias/comentar.php` con texto válido | Se guarda comentario y se muestra escapado con `htmlspecialchars()` en `ver.php` |
| CP-12 | Cambio de estado con trazabilidad | Sesión de `tecnico` asignado o `administrador` | Enviar `POST` a `/incidencias/cambiar_estado.php` con nuevo estado | Se actualiza `incidencias.estado` y se inserta fila en `historial_estados` con `autor_id`, estados y fecha |
| CP-13 | Asignación de técnico por admin | Sesión de `administrador` | Asignar técnico en `/admin/asignaciones.php` | Se actualiza `incidencias.tecnico_id` y se registra el movimiento en `historial_estados` |

## 4. Seguridad de formularios, sesiones y exposición web

| ID | Escenario | Precondiciones | Pasos | Resultado esperado |
|---|---|---|---|---|
| CP-14 | Rechazo de `POST` sin/con CSRF inválido | Token CSRF ausente o alterado | Enviar `POST` a `guardar.php`, `comentar.php`, `cambiar_estado.php` o `logout.php` | Respuesta `HTTP 403` o rechazo sin modificar la base de datos |
| CP-15 | Prevención de XSS almacenado | Sesión autenticada | Registrar título/comentario con `<script>alert(1)</script>` | Se renderiza como texto plano escapado; no se ejecuta script |
| CP-16 | Caducidad por inactividad | `ultima_actividad` anterior a `TIEMPO_INACTIVIDAD_MAX` | Realizar petición tras superar el tiempo límite | Se destruye la sesión y redirige a `/login.php?expirada=1` |
| CP-17 | Aislamiento de carpetas sensibles | Apache apuntando a `public/` | Solicitar por HTTP `/../config/conexion.php` o `/app/includes/auth.php` | Respuesta `HTTP 403` o `HTTP 404`; archivos no servidos |