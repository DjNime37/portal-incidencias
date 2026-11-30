<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

exigirRol('empleado', 'tecnico', 'administrador');

$incidenciaId = validarEnteroPositivo($_GET['id'] ?? null);
if ($incidenciaId === null) {
    http_response_code(400);
    exit('Identificador de incidencia no válido.');
}

$rol = rolActual() ?? 'empleado';
$usuarioId = usuarioIdActual() ?? 0;

try {
    $sql = 'SELECT i.id, i.titulo, i.descripcion, i.estado, i.prioridad,
                   i.categoria_id, i.autor_id, i.tecnico_id, i.creada_en, i.actualizada_en,
                   c.nombre AS categoria_nombre,
                   u_aut.nombre AS autor_nombre,
                   u_tec.nombre AS tecnico_nombre
            FROM incidencias i
            INNER JOIN categorias c ON i.categoria_id = c.id
            INNER JOIN usuarios u_aut ON i.autor_id = u_aut.id
            LEFT JOIN usuarios u_tec ON i.tecnico_id = u_tec.id
            WHERE i.id = ? LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$incidenciaId]);
    $incidencia = $stmt->fetch();

    if (!$incidencia) {
        http_response_code(404);
        $ruta404 = dirname(__DIR__) . '/errores/404.php';
        if (is_file($ruta404)) {
            require $ruta404;
            exit;
        }
        exit('Incidencia no encontrada.');
    }

    $esAutor = ((int) $incidencia['autor_id']) === $usuarioId;
    $esTecnicoAsignado = ($rol === 'tecnico') && ((int) ($incidencia['tecnico_id'] ?? 0)) === $usuarioId;
    $esAdmin = ($rol === 'administrador');

    $puedeVer = $esAdmin || $esTecnicoAsignado || ($rol === 'empleado' && $esAutor) || ($rol === 'tecnico' && $esAutor);
    if (!$puedeVer) {
        http_response_code(403);
        $ruta403 = dirname(__DIR__) . '/errores/403.php';
        if (is_file($ruta403)) {
            require $ruta403;
            exit;
        }
        exit('No tienes permiso para ver esta incidencia.');
    }

    $stmtCom = $pdo->prepare(
        'SELECT com.id, com.contenido, com.creado_en, u.nombre AS autor_nombre, u.rol AS autor_rol
         FROM comentarios com
         INNER JOIN usuarios u ON com.autor_id = u.id
         WHERE com.incidencia_id = ?
         ORDER BY com.creado_en ASC'
    );
    $stmtCom->execute([$incidenciaId]);
    $comentarios = $stmtCom->fetchAll();

    $stmtHist = $pdo->prepare(
        'SELECT h.estado_anterior, h.estado_nuevo, h.nota, h.cambiado_en,
                u_aut.nombre AS autor_nombre,
                u_tec.nombre AS tecnico_nombre
         FROM historial_estados h
         INNER JOIN usuarios u_aut ON h.autor_id = u_aut.id
         LEFT JOIN usuarios u_tec ON h.tecnico_asignado_id = u_tec.id
         WHERE h.incidencia_id = ?
         ORDER BY h.cambiado_en ASC'
    );
    $stmtHist->execute([$incidenciaId]);
    $historial = $stmtHist->fetchAll();
} catch (PDOException $e) {
    error_log('Error en incidencias/ver.php: ' . $e->getMessage());
    http_response_code(500);
    exit('No se ha podido cargar el detalle de la incidencia.');
}

$puedeComentar = $esAdmin || $esTecnicoAsignado || $esAutor;
$puedeCambiarEstado = $esAdmin || $esTecnicoAsignado;
$puedeEditar = $esAdmin || ($esAutor && $incidencia['estado'] === 'abierta');
$estadosPermitidos = ['abierta', 'en_proceso', 'resuelta', 'cerrada'];
$tokenCsrf = obtenerTokenCsrf();
$tituloPagina = 'Incidencia #' . (string) $incidencia['id'];

require_once __DIR__ . '/../../app/includes/cabecera.php';
?>
<section class="detalle-incidencia">
    <p><a href="/incidencias/listado.php">&larr; Volver al listado</a></p>

    <h1>#<?= e((string) $incidencia['id']) ?> — <?= e((string) $incidencia['titulo']) ?></h1>

    <?php if (isset($_GET['comentario']) && $_GET['comentario'] === 'ok'): ?>
        <div class="alerta alerta-exito"><p>Comentario añadido.</p></div>
    <?php endif; ?>
    <?php if (isset($_GET['estado']) && $_GET['estado'] === 'ok'): ?>
        <div class="alerta alerta-exito"><p>Estado actualizado correctamente.</p></div>
    <?php endif; ?>
    <?php if (isset($_GET['editada']) && $_GET['editada'] === '1'): ?>
        <div class="alerta alerta-exito"><p>Incidencia actualizada.</p></div>
    <?php endif; ?>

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
        <dd><?= e((string) ($incidencia['tecnico_nombre'] ?? 'Sin asignar')) ?></dd>
        <dt>Creada</dt>
        <dd><?= e((string) $incidencia['creada_en']) ?></dd>
    </dl>

    <div class="descripcion-incidencia">
        <h2>Descripción</h2>
        <p><?= nl2br(e((string) $incidencia['descripcion'])) ?></p>
    </div>

    <?php if ($puedeEditar): ?>
        <p><a class="boton boton-secundario" href="/incidencias/editar.php?id=<?= e((string) $incidencia['id']) ?>">Editar incidencia</a></p>
    <?php endif; ?>

    <?php if ($puedeCambiarEstado): ?>
        <section class="cambio-estado">
            <h2>Cambiar estado</h2>
            <form method="post" action="/incidencias/cambiar_estado.php">
                <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
                <input type="hidden" name="incidencia_id" value="<?= e((string) $incidencia['id']) ?>">

                <div class="campo">
                    <label for="estado">Nuevo estado</label>
                    <select id="estado" name="estado" required>
                        <?php foreach ($estadosPermitidos as $est): ?>
                            <option value="<?= e($est) ?>" <?= $incidencia['estado'] === $est ? 'selected' : '' ?>>
                                <?= e($est) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="campo">
                    <label for="nota">Nota de trazabilidad (opcional)</label>
                    <input id="nota" name="nota" type="text" maxlength="255">
                </div>

                <button type="submit">Actualizar estado</button>
            </form>
        </section>
    <?php endif; ?>

    <section class="comentarios-incidencia">
        <h2>Comentarios</h2>
        <?php if ($comentarios === []): ?>
            <p>Todavía no hay comentarios en esta incidencia.</p>
        <?php else: ?>
            <ul class="lista-comentarios">
                <?php foreach ($comentarios as $com): ?>
                    <li>
                        <strong><?= e((string) $com['autor_nombre']) ?></strong>
                        <span>(<?= e((string) $com['autor_rol']) ?> — <?= e((string) $com['creado_en']) ?>)</span>
                        <p><?= nl2br(e((string) $com['contenido'])) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($puedeComentar): ?>
            <form method="post" action="/incidencias/comentar.php">
                <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
                <input type="hidden" name="incidencia_id" value="<?= e((string) $incidencia['id']) ?>">

                <div class="campo">
                    <label for="contenido">Añadir comentario</label>
                    <textarea id="contenido" name="contenido" rows="3" maxlength="2000" required></textarea>
                </div>

                <button type="submit">Publicar comentario</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="historial-incidencia">
        <h2>Historial de estados</h2>
        <?php if ($historial === []): ?>
            <p>Sin registros en el historial.</p>
        <?php else: ?>
            <table class="tabla-datos">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Autor</th>
                        <th>Estado anterior</th>
                        <th>Estado nuevo</th>
                        <th>Técnico</th>
                        <th>Nota</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($historial as $h): ?>
                        <tr>
                            <td><?= e((string) $h['cambiado_en']) ?></td>
                            <td><?= e((string) $h['autor_nombre']) ?></td>
                            <td><?= e((string) ($h['estado_anterior'] ?? '—')) ?></td>
                            <td><?= e((string) $h['estado_nuevo']) ?></td>
                            <td><?= e((string) ($h['tecnico_nombre'] ?? '—')) ?></td>
                            <td><?= e((string) ($h['nota'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</section>
<?php
require_once __DIR__ . '/../../app/includes/pie.php';