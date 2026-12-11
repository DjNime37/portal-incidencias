<?php

declare(strict_types=1);

http_response_code(404);

require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

iniciarSesionSegura();

$tituloPagina = 'Página no encontrada (404)';
require_once __DIR__ . '/../../app/includes/cabecera.php';
?>
<section class="pagina-error">
    <h1>404 — Recurso no encontrado</h1>
    <p>La página o el registro solicitado no existe o ya no está disponible.</p>
    <div class="acciones-portada">
        <a class="boton" href="<?= e(ruta('index.php')) ?>">Volver al inicio</a>
        <?php if (usuarioAutenticado()): ?>
            <a class="boton boton-secundario" href="<?= e(ruta('incidencias/listado.php')) ?>">Ir a incidencias</a>
        <?php endif; ?>
    </div>
</section>
<?php
require_once __DIR__ . '/../../app/includes/pie.php';