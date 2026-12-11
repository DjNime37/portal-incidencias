<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

exigirRol('administrador');

$tituloPagina = 'Panel de administración';
$metricas = [
    'total_incidencias'  => 0,
    'sin_asignar'        => 0,
    'abiertas_proceso'   => 0,
    'usuarios_activos'   => 0,
    'categorias_activas' => 0,
];
$errorCarga = '';

try {
    $metricas['total_incidencias'] = (int) $pdo->query('SELECT COUNT(*) FROM incidencias')->fetchColumn();
    $metricas['sin_asignar'] = (int) $pdo->query(
        'SELECT COUNT(*) FROM incidencias WHERE tecnico_id IS NULL AND estado IN (\'abierta\', \'en_proceso\')'
    )->fetchColumn();
    $metricas['abiertas_proceso'] = (int) $pdo->query(
        'SELECT COUNT(*) FROM incidencias WHERE estado IN (\'abierta\', \'en_proceso\')'
    )->fetchColumn();
    $metricas['usuarios_activos'] = (int) $pdo->query(
        'SELECT COUNT(*) FROM usuarios WHERE activo = 1'
    )->fetchColumn();
    $metricas['categorias_activas'] = (int) $pdo->query(
        'SELECT COUNT(*) FROM categorias WHERE activa = 1'
    )->fetchColumn();
} catch (PDOException $e) {
    error_log('Error en admin/panel.php: ' . $e->getMessage());
    $errorCarga = 'No se han podido calcular las métricas del panel.';
}

require_once __DIR__ . '/../../app/includes/cabecera.php';
?>
<section class="panel-admin">
    <h1>Panel de administración</h1>

    <?php if ($errorCarga !== ''): ?>
        <div class="alerta alerta-error">
            <p><?= e($errorCarga) ?></p>
        </div>
    <?php else: ?>
        <div class="resumen-metricas">
            <article class="tarjeta-metrica">
                <h2>Incidencias activas</h2>
                <p><?= e((string) $metricas['abiertas_proceso']) ?></p>
            </article>
            <article class="tarjeta-metrica">
                <h2>Sin técnico asignado</h2>
                <p><?= e((string) $metricas['sin_asignar']) ?></p>
            </article>
            <article class="tarjeta-metrica">
                <h2>Total incidencias</h2>
                <p><?= e((string) $metricas['total_incidencias']) ?></p>
            </article>
            <article class="tarjeta-metrica">
                <h2>Usuarios activos</h2>
                <p><?= e((string) $metricas['usuarios_activos']) ?></p>
            </article>
            <article class="tarjeta-metrica">
                <h2>Categorías activas</h2>
                <p><?= e((string) $metricas['categorias_activas']) ?></p>
            </article>
        </div>
    <?php endif; ?>

    <nav class="accesos-admin" aria-label="Gestión administrativa">
        <a class="boton" href="<?= e(ruta('admin/asignaciones.php')) ?>">Asignar incidencias</a>
        <a class="boton boton-secundario" href="<?= e(ruta('admin/usuarios.php')) ?>">Gestionar usuarios</a>
        <a class="boton boton-secundario" href="<?= e(ruta('admin/categorias.php')) ?>">Gestionar categorías</a>
        <a class="boton boton-secundario" href="<?= e(ruta('incidencias/listado.php')) ?>">Ver todas las incidencias</a>
    </nav>
</section>
<?php
require_once __DIR__ . '/../../app/includes/pie.php';