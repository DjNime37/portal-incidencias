<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

// Permitimos acceder a empleados, técnicos y administradores.
exigirRol('empleado', 'tecnico', 'administrador');

// Validamos el identificador recibido por GET.
$incidenciaId = validarEnteroPositivo($_GET['id'] ?? null);

if ($incidenciaId === null) {
    http_response_code(400);
    exit('Identificador de incidencia no válido.');
}

// Recuperamos el rol y el identificador del usuario actual.
$rol = rolActual() ?? 'empleado';
$usuarioId = usuarioIdActual() ?? 0;

try {

    // Recuperamos la incidencia y sus relaciones utilizando
    // los nombres reales de las columnas de la base de datos.
    $sql = '
        SELECT
            i.id_incidencia AS id,
            i.titulo,
            i.descripcion,
            i.id_estado AS estado_id,
            e.nombre AS estado,
            i.prioridad,
            i.id_categoria AS categoria_id,
            i.id_creador AS autor_id,
            i.id_tecnico AS tecnico_id,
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
            ON i.id_tecnico = u_tec.id_usuario

        WHERE i.id_incidencia = ?

        LIMIT 1
    ';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$incidenciaId]);

    $incidencia = $stmt->fetch(PDO::FETCH_ASSOC);

    // Comprobamos que la incidencia existe.
    if (!$incidencia) {

        http_response_code(404);

        $ruta404 = dirname(__DIR__) . '/errores/404.php';

        if (is_file($ruta404)) {
            require $ruta404;
            exit;
        }

        exit('Incidencia no encontrada.');
    }

    // Comprobamos la relación entre el usuario y la incidencia.
    $esAutor = ((int) $incidencia['autor_id']) === $usuarioId;

    $esTecnicoAsignado =
        $rol === 'tecnico' &&
        ((int) ($incidencia['tecnico_id'] ?? 0)) === $usuarioId;

    $esAdmin = $rol === 'administrador';

    // Determinamos si el usuario puede consultar la incidencia.
    $puedeVer =
        $esAdmin ||
        $esTecnicoAsignado ||
        ($rol === 'empleado' && $esAutor) ||
        ($rol === 'tecnico' && $esAutor);

    if (!$puedeVer) {

        http_response_code(403);

        $ruta403 = dirname(__DIR__) . '/errores/403.php';

        if (is_file($ruta403)) {
            require $ruta403;
            exit;
        }

        exit('No tienes permiso para ver esta incidencia.');
    }

    // Recuperamos los comentarios de la incidencia.
    // Los roles se obtienen mediante la tabla roles.
    $stmtCom = $pdo->prepare(
        'SELECT
            com.id_comentario,
            com.contenido,
            com.fecha AS creado_en,
            u.nombre AS autor_nombre,
            r.nombre AS autor_rol

         FROM comentarios com

         INNER JOIN usuarios u
            ON com.id_usuario = u.id_usuario

         INNER JOIN roles r
            ON u.id_rol = r.id_rol

         WHERE com.id_incidencia = ?

         ORDER BY com.fecha ASC'
    );

    $stmtCom->execute([$incidenciaId]);

    $comentarios = $stmtCom->fetchAll(PDO::FETCH_ASSOC);

    // Recuperamos el historial de cambios de estado.
    $stmtHist = $pdo->prepare(
        'SELECT
            h.id_cambio,
            h.fecha AS cambiado_en,
            h.observacion AS nota,
            u.nombre AS autor_nombre,
            e_ant.nombre AS estado_anterior,
            e_nuevo.nombre AS estado_nuevo

         FROM historial_estados h

         INNER JOIN usuarios u
            ON h.id_usuario = u.id_usuario

         LEFT JOIN estados e_ant
            ON h.id_estado_anterior = e_ant.id_estado

         INNER JOIN estados e_nuevo
            ON h.id_estado_nuevo = e_nuevo.id_estado

         WHERE h.id_incidencia = ?

         ORDER BY h.fecha ASC'
    );

    $stmtHist->execute([$incidenciaId]);

    $historial = $stmtHist->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    // Guardamos el error técnico en el registro de PHP.
    error_log('Error en incidencias/ver.php: ' . $e->getMessage());

    http_response_code(500);

    exit('No se ha podido cargar el detalle de la incidencia: no tienes el rol necesario');
}

// Determinamos los permisos de las acciones.
$puedeComentar = $esAdmin || $esTecnicoAsignado || $esAutor;

$puedeCambiarEstado = $esAdmin || $esTecnicoAsignado;

// Solo el administrador o el autor pueden editar una incidencia abierta.
$puedeEditar =
    $esAdmin ||
    ($esAutor && (int) $incidencia['estado_id'] === 1);

// Estados permitidos.
// Conservamos los valores de formulario anteriores.
$estadosPermitidos = [
    1 => 'abierta',
    2 => 'en_proceso',
    3 => 'resuelta',
    4 => 'cerrada',
];

$nombresEstados = [
    1 => 'Abierta',
    2 => 'En curso',
    3 => 'Resuelta',
    4 => 'Cerrada',
];

$tokenCsrf = obtenerTokenCsrf();

$idInc = (int) $incidencia['id'];
$tituloPagina = 'Incidencia #' . (string) $idInc;

// Cargamos la cabecera común.
require_once __DIR__ . '/../../app/includes/cabecera.php';

?>

<section class="detalle-incidencia">

    <p>
        <a href="<?= e(ruta('incidencias/listado.php')) ?>">&larr; Volver al listado</a>
    </p>

    <h1>
        #<?= e((string) $idInc) ?>
        — <?= e((string) $incidencia['titulo']) ?>
    </h1>

    <!-- Mensajes de confirmación. -->
    <?php if (isset($_GET['comentario']) && $_GET['comentario'] === 'ok'): ?>

        <div class="alerta alerta-exito">
            <p>Comentario añadido.</p>
        </div>

    <?php endif; ?>

    <?php if (isset($_GET['estado']) && $_GET['estado'] === 'ok'): ?>

        <div class="alerta alerta-exito">
            <p>Estado actualizado correctamente.</p>
        </div>

    <?php endif; ?>

    <?php if (isset($_GET['editada']) && $_GET['editada'] === '1'): ?>

        <div class="alerta alerta-exito">
            <p>Incidencia actualizada.</p>
        </div>

    <?php endif; ?>

    <!-- Información general de la incidencia. -->
    <dl class="ficha-incidencia">

        <dt>Estado</dt>
        <dd><?= e((string) $incidencia['estado']) ?></dd>

        <dt>Prioridad</dt>
        <dd><?= e((string) $incidencia['prioridad']) ?></dd>

        <dt>Categoría</dt>
        <dd><?= e((string) $incidencia['categoria_nombre']) ?></dd>

        <dt>Autor</dt>
        <dd><?= e((string) $incidencia['autor_nombre']) ?></dd>

        <dt>Técnico asignado</dt>
        <dd>
            <?= e((string) ($incidencia['tecnico_nombre'] ?? 'Sin asignar')) ?>
        </dd>

        <dt>Creada</dt>
        <dd><?= e((string) $incidencia['creada_en']) ?></dd>

    </dl>

    <!-- Descripción de la incidencia. -->
    <div class="descripcion-incidencia">

        <h2>Descripción</h2>

        <p><?= nl2br(e((string) $incidencia['descripcion'])) ?></p>

    </div>

    <!-- Edición de la incidencia. -->
    <?php if ($puedeEditar): ?>

        <p>
            <a
                class="boton boton-secundario"
                href="<?= e(ruta('incidencias/editar.php?id=' . $idInc)) ?>"
            >
                Editar incidencia
            </a>
        </p>

    <?php endif; ?>

    <!-- Cambio de estado. -->
    <?php if ($puedeCambiarEstado): ?>

        <section class="cambio-estado">

            <h2>Cambiar estado</h2>

            <form method="post" action="<?= e(ruta('incidencias/cambiar_estado.php')) ?>">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($tokenCsrf) ?>"
                >

                <input
                    type="hidden"
                    name="incidencia_id"
                    value="<?= e((string) $idInc) ?>"
                >

                <div class="campo">

                    <label for="estado">Nuevo estado</label>

                    <select id="estado" name="estado" required>

                        <?php foreach ($estadosPermitidos as $idEstado => $est): ?>

                            <option
                                value="<?= e($est) ?>"
                                <?= (int) $incidencia['estado_id'] === $idEstado ? 'selected' : '' ?>
                            >
                                <?= e($nombresEstados[$idEstado]) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="campo">

                    <label for="nota">Nota de trazabilidad (opcional)</label>

                    <input
                        id="nota"
                        name="nota"
                        type="text"
                        maxlength="255"
                    >

                </div>

                <button type="submit">Actualizar estado</button>

            </form>

        </section>

    <?php endif; ?>

    <!-- Comentarios de la incidencia. -->
    <section class="comentarios-incidencia">

        <h2>Comentarios</h2>

        <?php if ($comentarios === []): ?>

            <p>Todavía no hay comentarios en esta incidencia.</p>

        <?php else: ?>

            <ul class="lista-comentarios">

                <?php foreach ($comentarios as $com): ?>

                    <li>

                        <strong><?= e((string) $com['autor_nombre']) ?></strong>

                        <span>
                            (<?= e((string) $com['autor_rol']) ?>
                            — <?= e((string) $com['creado_en']) ?>)
                        </span>

                        <p>
                            <?= nl2br(e((string) $com['contenido'])) ?>
                        </p>

                    </li>

                <?php endforeach; ?>

            </ul>

        <?php endif; ?>

        <!-- Formulario para añadir comentarios. -->
        <?php if ($puedeComentar): ?>

            <form method="post" action="<?= e(ruta('incidencias/comentar.php')) ?>">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($tokenCsrf) ?>"
                >

                <input
                    type="hidden"
                    name="incidencia_id"
                    value="<?= e((string) $idInc) ?>"
                >

                <div class="campo">

                    <label for="contenido">Añadir comentario</label>

                    <textarea
                        id="contenido"
                        name="contenido"
                        rows="3"
                        maxlength="2000"
                        required
                    ></textarea>

                </div>

                <button type="submit">Publicar comentario</button>

            </form>

        <?php endif; ?>

    </section>

    <!-- Historial de cambios de estado. -->
    <section class="historial-incidencia">

        <h2>Historial de estados</h2>

        <?php if ($historial === []): ?>

            <p>Sin registros en el historial.</p>

        <?php else: ?>

            <table class="tabla-datos">

                <thead>

                    <tr>
                        <th>Fecha</th>
                        <th>Usuario</th>
                        <th>Estado anterior</th>
                        <th>Estado nuevo</th>
                        <th>Nota</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($historial as $h): ?>

                        <tr>

                            <td>
                                <?= e((string) $h['cambiado_en']) ?>
                            </td>

                            <td>
                                <?= e((string) $h['autor_nombre']) ?>
                            </td>

                            <td>
                                <?= e((string) ($h['estado_anterior'] ?? '—')) ?>
                            </td>

                            <td>
                                <?= e((string) $h['estado_nuevo']) ?>
                            </td>

                            <td>
                                <?= e((string) ($h['nota'] ?? '')) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php endif; ?>

    </section>

</section>

<?php

// Cargamos el pie común de la página.
require_once __DIR__ . '/../../app/includes/pie.php';

?>