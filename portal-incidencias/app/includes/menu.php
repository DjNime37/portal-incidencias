<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/funciones.php';

iniciarSesionSegura();

$autenticado = usuarioAutenticado();
$rol = rolActual();
$nombreUsuario = isset($_SESSION['nombre']) && is_string($_SESSION['nombre']) ? $_SESSION['nombre'] : '';
?>
<nav class="menu-principal" aria-label="Navegación principal">
    <ul>
        <li><a href="/index.php">Inicio</a></li>

        <?php if (!$autenticado): ?>
            <li><a href="/login.php">Iniciar sesión</a></li>
            <li><a href="/registro.php">Registrarse</a></li>
        <?php else: ?>
            <li><a href="/incidencias/listado.php">Incidencias</a></li>
            <li><a href="/incidencias/nueva.php">Nueva incidencia</a></li>

            <?php if ($rol === 'tecnico'): ?>
                <li><a href="/tecnico/asignadas.php">Asignadas a mí</a></li>
            <?php endif; ?>

            <?php if ($rol === 'administrador'): ?>
                <li><a href="/admin/panel.php">Panel admin</a></li>
                <li><a href="/admin/usuarios.php">Usuarios</a></li>
                <li><a href="/admin/categorias.php">Categorías</a></li>
                <li><a href="/admin/asignaciones.php">Asignaciones</a></li>
            <?php endif; ?>

            <li class="menu-usuario">
                <span><?= e($nombreUsuario) ?> (<?= e($rol ?? '') ?>)</span>
            </li>
            <li>
                <form method="post" action="/logout.php" class="form-inline">
                    <input type="hidden" name="csrf_token" value="<?= e(obtenerTokenCsrf()) ?>">
                    <button type="submit">Cerrar sesión</button>
                </form>
            </li>
        <?php endif; ?>
    </ul>
</nav>