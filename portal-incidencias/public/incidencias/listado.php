<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

exigirRol('empleado', 'tecnico', 'administrador');

$tituloPagina = 'Listado de incidencias';
$rol = rolActual() ?? 'empleado';
$usuarioId = usuarioIdActual() ?? 0;
$incidencias = [];
$errorCarga = '';

try {
    if ($rol === 'administrador') {
        $sql = 'SELECT i.id, i.titulo, i.estado, i.prioridad, i.creada_en,
                       c.nombre AS categoria_nombre,
                       u_aut.nombre AS autor_nombre,
                       u_tec.nombre AS tecnico_nombre
                FROM incidencias i
                INNER JOIN categorias c ON i.categoria_id = c.id
                INNER JOIN usuarios u_aut ON i.autor_id = u_aut.id
                LEFT JOIN usuarios u_tec ON i.tecnico_id = u_tec.id
                ORDER BY i.creada_en DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
    } elseif ($rol === 'tecnico') {
        $sql = 'SELECT i.id, i.titulo, i.estado, i.prioridad, i.creada_en,
                       c.nombre AS categoria_nombre,
                       u_aut.nombre AS autor_nombre,
                       u_tec.nombre AS tecnico_nombre
                FROM incidencias i
                INNER JOIN categorias c ON i.categoria_id = c.id
                INNER JOIN usuarios u_aut ON i.autor_id = u_aut.id
                LEFT JOIN usuarios u_tec ON i.tecnico_id = u_tec.id
                WHERE i.tecnico_id = ? OR i.autor_id = ?
                ORDER BY i.creada_en DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$usuarioId, $usuarioId]);
    } else {
        $sql = 'SELECT i.id, i.titulo, i.estado, i.prioridad, i.creada_en,
                       c.nombre AS categoria_nombre,
                       u_aut.nombre AS autor_nombre,
                       u_tec.nombre AS tecnico_nombre
                FROM incidencias i
                INNER JOIN categorias c ON i.categoria_id = c.id
                INNER JOIN usuarios u_aut ON i.autor_id = u_aut.id
                LEFT JOIN usuarios u_tec ON i.tecnico_id = u_tec.id
                WHERE i.autor_id = ?
                ORDER BY i.creada_en DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$usuarioId]);
    }

    $incidencias = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Error en incidencias/listado.php: ' . $e->getMessage());
    $errorCarga = 'No se ha podido cargar el listado de incidencias.';
}

require_once __DIR__ . '/../../app/includes/cabecera.php';
?>
<section class="listado-incidencias">
    <div class="encabezado-seccion">
        <h1>Incidencias</h1>
        <a class="boton" href="/incidencias/nueva.php">Nueva incidencia</a>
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
                    <tr>
                        <td><?= e((string) $inc['id']) ?></td>
                        <td><?= e((string) $inc['titulo']) ?></td>
                        <td><?= e((string) $inc['categoria_nombre']) ?></td>
                        <td><?= e((string) $inc['prioridad']) ?></td>
                        <td><?= e((string) $inc['estado']) ?></td>
                        <td><?= e((string) $inc['autor_nombre']) ?></td>
                        <td><?= e((string) ($inc['tecnico_nombre'] ?? 'Sin asignar')) ?></td>
                        <td><?= e((string) $inc['creada_en']) ?></td>
                        <td>
                            <a href="/incidencias/ver.php?id=<?= e((string) $inc['id']) ?>">Ver</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php
require_once __DIR__ . '/../../app/includes/pie.php';