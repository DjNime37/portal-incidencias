<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/includes/funciones.php';

iniciarSesionSegura();

$tituloPagina = 'Inicio';
$autenticado = usuarioAutenticado();
$rol = rolActual();

require_once __DIR__ . '/../app/includes/cabecera.php';
?>
<section class="portada">
    <h1>Portal de Incidencias Informáticas</h1>
    <p>Gestión centralizada de incidencias, asignación a técnicos, seguimiento de estados y comentarios con trazabilidad.</p>

    <?php if (!$autenticado): ?>
        <div class="acciones-portada">
            <a class="boton" href="<?= e(ruta('login.php')) ?>">Iniciar sesión</a>
            <a class="boton boton-secundario" href="<?= e(ruta('registro.php')) ?>">Registrarse como empleado</a>
        </div>
    <?php else: ?>
        <div class="acciones-portada">
            <a class="boton" href="<?= e(ruta('incidencias/listado.php')) ?>">Ver incidencias</a>
            <a class="boton boton-secundario" href="<?= e(ruta('incidencias/nueva.php')) ?>">Registrar incidencia</a>
            <?php if ($rol === 'tecnico'): ?>
                <a class="boton boton-secundario" href="<?= e(ruta('tecnico/asignadas.php')) ?>">Incidencias asignadas</a>
            <?php elseif ($rol === 'administrador'): ?>
                <a class="boton boton-secundario" href="<?= e(ruta('admin/panel.php')) ?>">Ir al panel de administración</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<section class="perfiles-resumen">
    <h2>Perfiles y alcance</h2>
    <ul>
        <li><strong>Visitante:</strong> consulta la presentación, se registra como empleado o inicia sesión.</li>
        <li><strong>Empleado:</strong> crea incidencias, revisa las suyas y añade comentarios.</li>
        <li><strong>Técnico:</strong> consulta las incidencias asignadas, comenta y actualiza su estado.</li>
        <li><strong>Administrador:</strong> administra usuarios, categorías, asignaciones y todas las incidencias.</li>
    </ul>
</section>
<?php
require_once __DIR__ . '/../app/includes/pie.php';