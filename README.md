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

