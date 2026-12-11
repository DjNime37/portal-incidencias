<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

exigirRol('tecnico');

$tituloPagina = 'Incidencias asignadas';
$tecnicoId = usuarioIdActual() ?? 0;
$incidencias = [];
$errorCarga = '';

try {
    $sql = 'SELECT i.id, i.titulo, i.estado, i.prioridad, i.creada_en, i.actualizada_en,
                   c.nombre AS categoria_nombre,
                   u_aut.nombre AS autor_nombre
            FROM incidencias i
            INNER JOIN categorias c ON i.categoria_id = c.id
            INNER JOIN usuarios u_aut ON i.autor_id = u_aut.id
            WHERE i.tecnico_id = ?
            ORDER BY FIELD(i.prioridad, \'critica\', \'alta\', \'media\', \'baja\'), i.creada_en ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$tecnicoId]);
    $incidencias = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Error en tecnico/asignadas.php: ' . $e->getMessage());
    $errorCarga = 'No se han podido cargar las incidencias asignadas.';
}

require_once __DIR__ . '/../../app/includes/cabecera.php';
?>
<section class="cola-tecnico">
    <div class="encabezado-seccion">
        <h1>Incidencias asignadas a mí</h1>
        <a class="boton boton-secundario" href="<?= e(ruta('incidencias/listado.php')) ?>">Ver listado general</a>
    </div>

    <?php if ($errorCarga !== ''): ?>
        <div class="alerta alerta-error">
            <p><?= e($errorCarga) ?></p>
        </div>
    <?php elseif ($incidencias === []): ?>
        <p>No tienes incidencias asignadas actualmente.</p>
    <?php else: ?>
        <table class="tabla-datos">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Título</th>
                    <th>Categoría</th>
                    <th>Prioridad</th>
                    <th>Estado</th>
                    <th>Solicitante</th>
                    <th>Creada</th>
                    <th>Acción</th>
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
                        <td><?= e((string) $inc['creada_en']) ?></td>
                        <td>
                            <a href="<?= e(ruta('incidencias/ver.php?id=' . $idInc)) ?>">Gestionar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php
require_once __DIR__ . '/../../app/includes/pie.php';