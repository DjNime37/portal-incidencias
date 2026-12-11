<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

exigirRol('administrador');

$tituloPagina = 'Asignación de incidencias';
$adminId = usuarioIdActual() ?? 0;
$errores = [];
$mensajeExito = '';

$tecnicos = [];
try {
    $stmtTec = $pdo->prepare(
        'SELECT id, nombre FROM usuarios WHERE rol = \'tecnico\' AND activo = 1 ORDER BY nombre ASC'
    );
    $stmtTec->execute();
    $tecnicos = $stmtTec->fetchAll();
} catch (PDOException $e) {
    error_log('Error cargando técnicos en admin/asignaciones.php: ' . $e->getMessage());
    $errores[] = 'No se han podido cargar los técnicos disponibles.';
}

$tecnicosValidosIds = array_map(static fn(array $t): int => (int) $t['id'], $tecnicos);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token CSRF no válido. Recarga la página e inténtalo de nuevo.';
    }

    $incidenciaId = validarEnteroPositivo($_POST['incidencia_id'] ?? null);
    $tecnicoRaw = limpiarTexto($_POST['tecnico_id'] ?? null);
    $nuevoTecnicoId = null;

    if ($tecnicoRaw !== '') {
        $validado = validarEnteroPositivo($tecnicoRaw);
        if ($validado === null || !in_array($validado, $tecnicosValidosIds, true)) {
            $errores[] = 'El técnico seleccionado no es válido o no está activo.';
        } else {
            $nuevoTecnicoId = $validado;
        }
    }

    if ($incidenciaId === null) {
        $errores[] = 'Incidencia no válida.';
    }

    if ($errores === [] && $incidenciaId !== null) {
        try {
            $stmtInc = $pdo->prepare('SELECT id, estado, tecnico_id FROM incidencias WHERE id = ? LIMIT 1');
            $stmtInc->execute([$incidenciaId]);
            $incidencia = $stmtInc->fetch();

            if (!$incidencia) {
                $errores[] = 'La incidencia indicada no existe.';
            } else {
                $estadoActual = (string) $incidencia['estado'];
                $nuevoEstado = ($nuevoTecnicoId !== null && $estadoActual === 'abierta')
                    ? 'en_proceso'
                    : $estadoActual;

                $pdo->beginTransaction();

                $stmtUpd = $pdo->prepare(
                    'UPDATE incidencias SET tecnico_id = ?, estado = ? WHERE id = ?'
                );
                $stmtUpd->execute([$nuevoTecnicoId, $nuevoEstado, $incidenciaId]);

                $notaHistorial = $nuevoTecnicoId !== null
                    ? 'Incidencia asignada a técnico'
                    : 'Técnico desasignado de la incidencia';

                $stmtHist = $pdo->prepare(
                    'INSERT INTO historial_estados (incidencia_id, autor_id, estado_anterior, estado_nuevo, tecnico_asignado_id, nota)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmtHist->execute([
                    $incidenciaId,
                    $adminId,
                    $estadoActual,
                    $nuevoEstado,
                    $nuevoTecnicoId,
                    $notaHistorial,
                ]);

                $pdo->commit();

                iniciarSesionSegura();
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $mensajeExito = 'Asignación actualizada y registrada en el historial.';
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Error asignando incidencia en admin/asignaciones.php: ' . $e->getMessage());
            $errores[] = 'No se ha podido actualizar la asignación.';
        }
    }
}

$incidencias = [];
try {
    $sql = 'SELECT i.id, i.titulo, i.estado, i.prioridad, i.tecnico_id, i.creada_en,
                   c.nombre AS categoria_nombre,
                   u_aut.nombre AS autor_nombre
            FROM incidencias i
            INNER JOIN categorias c ON i.categoria_id = c.id
            INNER JOIN usuarios u_aut ON i.autor_id = u_aut.id
            ORDER BY FIELD(i.estado, \'abierta\', \'en_proceso\', \'resuelta\', \'cerrada\'), i.creada_en DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $incidencias = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Error cargando incidencias en admin/asignaciones.php: ' . $e->getMessage());
    $errores[] = 'No se han podido cargar las incidencias.';
}

$tokenCsrf = obtenerTokenCsrf();
require_once __DIR__ . '/../../app/includes/cabecera.php';
?>
<section class="asignacion-incidencias">
    <h1>Asignación de técnicos</h1>

    <?php if ($mensajeExito !== ''): ?>
        <div class="alerta alerta-exito"><p><?= e($mensajeExito) ?></p></div>
    <?php endif; ?>

    <?php foreach ($errores as $error): ?>
        <div class="alerta alerta-error"><p><?= e($error) ?></p></div>
    <?php endforeach; ?>

    <?php if ($incidencias === []): ?>
        <p>No hay incidencias registradas.</p>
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
                    <th>Técnico asignado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($incidencias as $inc): ?>
                    <?php
                    $idInc = (int) $inc['id'];
                    $tecActual = $inc['tecnico_id'] !== null ? (int) $inc['tecnico_id'] : null;
                    ?>
                    <tr>
                        <td><?= e((string) $idInc) ?></td>
                        <td><a href="<?= e(ruta('incidencias/ver.php?id=' . $idInc)) ?>"><?= e((string) $inc['titulo']) ?></a></td>
                        <td><?= e((string) $inc['categoria_nombre']) ?></td>
                        <td><?= e((string) $inc['prioridad']) ?></td>
                        <td><?= e((string) $inc['estado']) ?></td>
                        <td><?= e((string) $inc['autor_nombre']) ?></td>
                        <td>
                            <form method="post" action="<?= e(ruta('admin/asignaciones.php')) ?>" class="form-inline">
                                <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
                                <input type="hidden" name="incidencia_id" value="<?= e((string) $idInc) ?>">
                                <select name="tecnico_id" aria-label="Técnico para incidencia #<?= e((string) $idInc) ?>">
                                    <option value="">Sin asignar</option>
                                    <?php foreach ($tecnicos as $tec): ?>
                                        <?php $idTec = (int) $tec['id']; ?>
                                        <option value="<?= e((string) $idTec) ?>" <?= $tecActual === $idTec ? 'selected' : '' ?>>
                                            <?= e((string) $tec['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Asignar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php
require_once __DIR__ . '/../../app/includes/pie.php';