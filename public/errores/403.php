<?php

declare(strict_types=1);

http_response_code(403);

require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

iniciarSesionSegura();

$tituloPagina = 'Acceso denegado (403)';
require_once __DIR__ . '/../../app/includes/cabecera.php';
?>
<section class="pagina-error">
    <h1>403 — Acceso denegado</h1>
    <p>No dispones de permisos suficientes para acceder a este recurso o realizar esta acción.</p>
    <div class="acciones-portada">
        <a class="boton" href="<?= e(ruta('index.php')) ?>">Volver al inicio</a>
        <?php if (usuarioAutenticado()): ?>
            <a class="boton boton-secundario" href="<?= e(ruta('incidencias/listado.php')) ?>">Ir a incidencias</a>
        <?php else: ?>
            <a class="boton boton-secundario" href="<?= e(ruta('login.php')) ?>">Iniciar sesión</a>
        <?php endif; ?>
    </div>
</section>
<?php
require_once __DIR__ . '/../../app/includes/pie.php';