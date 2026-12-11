# Portal de Incidencias (`portal-incidencias`)

Aplicación web clásica en PHP y MySQL/MariaDB (mediante PDO) para registrar incidencias informáticas, asignarlas a técnicos, añadir comentarios, actualizar estados con trazabilidad en `historial_estados` y cerrar solicitudes. Proyecto independiente de AulaNova con fines didácticos; **no utiliza arquitectura MVC**.

Versión de referencia: noviembre de 2026. Todos los nombres, direcciones y credenciales de ejemplo son ficticios.

---

## Propósito y alcance funcional

Plataforma de soporte técnico organizada por fases para verificar cada funcionalidad y cada control de seguridad:

| Perfil | Qué puede hacer |
|---|---|
| **Visitante** | Ver la presentación del servicio, registrarse como empleado e iniciar sesión. |
| **Empleado** | Crear incidencias, consultar las propias, editar las suyas mientras estén abiertas y añadir comentarios a ellas. |
| **Técnico** | Consultar incidencias asignadas (y las propias si crea alguna), añadir comentarios y cambiar el estado de las asignadas. |
| **Administrador** | Gestionar categorías, usuarios, asignaciones de técnicos y todas las incidencias. |

---

## Arquitectura y estructura de carpetas

La carpeta `public/` es la única raíz web configurada en Apache; `app/`, `config/`, `database/`, `tests/` y `docs/` permanecen fuera de la publicación. Si el hosting impone `public_html`, se adapta la ubicación conservando esa separación.

```text
portal-incidencias/
  app/
    includes/
      auth.php            # comprobar sesión y rol
      funciones.php       # validación, escape, CSRF, ruta() y redirigir()
      cabecera.php        # plantilla HTML común
      menu.php            # navegación según rol
      pie.php             # cierre de plantilla
  config/
    conexion.php          # crea PDO; fuera de public
    entorno.php           # configuración por entorno
  database/
    portal_incidencias.sql
  public/
    index.php
    registro.php
    login.php
    logout.php
    incidencias/
      listado.php
      nueva.php
      ver.php
      editar.php
      guardar.php
      cambiar_estado.php
      comentar.php
    tecnico/
      asignadas.php
    admin/
      panel.php
      usuarios.php
      editar_usuario.php
      categorias.php
      asignaciones.php
    errores/
      403.php
      404.php
    css/estilos.css
    js/main.js
    .htaccess
  tests/
    casos_prueba.md
  docs/
    instalacion.md
    manual_usuario.md
    registro_pruebas.md
  .gitignore
  README.md