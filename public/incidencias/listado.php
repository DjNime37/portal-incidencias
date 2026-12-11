<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

// Permitimos el acceso a los tres perfiles autorizados.
exigirRol('empleado', 'tecnico', 'administrador');

$tituloPagina = 'Listado de incidencias';
$rol = rolActual() ?? 'empleado';
$usuarioId = usuarioIdActual() ?? 0;
$incidencias = [];
$errorCarga = '';

try {

    // Consulta común con los nombres REALES de las columnas de la base de datos.
    $sql = 'SELECT
                i.id_incidencia AS id,
                i.titulo,
                e.nombre AS estado,
                i.prioridad,
                i.fecha_creacion AS creada_en,
                c.nombre AS categoria_nombre,
                u_aut.nombre AS autor_nombre,
                u_tec.nombre AS tecnico_nombre

            FROM incidencias i

            INNER JOIN categorias c
                ON i.id_categoria = c.id_categoria

            INNER JOIN estados e
                ON i.id_estado = e.id_estado

            INNER JOIN usuarios u_aut
                ON i.id_creador = u_aut.id_usuario

            LEFT JOIN usuarios u_tec
                ON i.id_tecnico = u_tec.id_usuario';

    // El administrador puede consultar todas las incidencias.
    if ($rol === 'administrador') {

        $sql .= ' ORDER BY i.fecha_creacion DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute();

    // El técnico consulta las incidencias asignadas a él
    // y las que haya creado personalmente.
    } elseif ($rol === 'tecnico') {

        $sql .= ' WHERE i.id_tecnico = ?
                  OR i.id_creador = ?
                  ORDER BY i.fecha_creacion DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$usuarioId, $usuarioId]);

    // El empleado solamente consulta sus propias incidencias.
    } else {

        $sql .= ' WHERE i.id_creador = ?
                  ORDER BY i.fecha_creacion DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$usuarioId]);
    }

    // Recuperamos todas las incidencias obtenidas.
    $incidencias = $stmt->fetchAll();

} catch (PDOException $e) {

    // Guardamos el error técnico en el registro del servidor.
    error_log('Error en incidencias/listado.php: ' . $e->getMessage());

    // Mostramos un mensaje controlado al usuario.
    $errorCarga = 'No se ha podido cargar el listado de incidencias.';
}

// Cargamos la cabecera común de la aplicación.
require_once __DIR__ . '/../../app/includes/cabecera.php';

?>

<section class="listado-incidencias">

    <div class="encabezado-seccion">
        <h1>Incidencias</h1>

        <a class="boton" href="<?= e(ruta('incidencias/nueva.php')) ?>">
            Nueva incidencia
        </a>
    </div>

    <?php if (isset($_GET['creada']) && $_GET['creada'] === '1'): ?>

        <div class="alerta alerta-exito">
            <p>La incidencia se ha registrado correctamente.</p>
        </div>

    <?php endif; ?>

    <?php if ($errorCarga !== ''): ?>

        <div class="alerta alerta-error">
            <p><?= e($errorCarga) ?></p>
        </div>

    <?php elseif ($incidencias === []): ?>

        <p>No hay incidencias disponibles para tu perfil.</p>

    <?php else: ?>

        <table class="tabla-datos">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Título</th>
                    <th>Categoría</th>
                    <th>Prioridad</th>
                    <th>Estado</th>
                    <th>Autor</th>
                    <th>Técnico</th>
                    <th>Fecha</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($incidencias as $inc): ?>

                    <?php $idInc = (int) $inc['id']; ?>

                    <tr>

                        <td><?= e((string) $idInc) ?></td>

                        <td><?= e((string) $inc['titulo']) ?></td>

                        <td><?= e((string) $inc['categoria_nombre']) ?></td>

                        <td><?= e((string) $inc['prioridad']) ?></td>

                        <td><?= e((string) $inc['estado']) ?></td>

                        <td><?= e((string) $inc['autor_nombre']) ?></td>

                        <td>
                            <?= e((string) ($inc['tecnico_nombre'] ?? 'Sin asignar')) ?>
                        </td>

                        <td><?= e((string) $inc['creada_en']) ?></td>

                        <td>
                            <a href="<?= e(ruta('incidencias/ver.php?id=' . $idInc)) ?>">
                                Ver
                            </a>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

    <?php endif; ?>

</section>

<?php

// Cargamos el pie común de la aplicación.
require_once __DIR__ . '/../../app/includes/pie.php';