<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

exigirRol('empleado', 'tecnico', 'administrador');

iniciarSesionSegura();

$tituloPagina = 'Nueva incidencia';
$categorias = [];
$errores = [];

if (!empty($_SESSION['form_incidencia_errores']) && is_array($_SESSION['form_incidencia_errores'])) {
    $errores = array_filter($_SESSION['form_incidencia_errores'], 'is_string');
    unset($_SESSION['form_incidencia_errores']);
}

$datosPrevios = [
    'titulo'       => '',
    'categoria_id' => '',
    'prioridad'    => 'media',
    'descripcion'  => '',
];

if (!empty($_SESSION['form_incidencia_datos']) && is_array($_SESSION['form_incidencia_datos'])) {
    foreach ($datosPrevios as $clave => $defecto) {
        if (isset($_SESSION['form_incidencia_datos'][$clave]) && is_string($_SESSION['form_incidencia_datos'][$clave])) {
            $datosPrevios[$clave] = $_SESSION['form_incidencia_datos'][$clave];
        }
    }
    unset($_SESSION['form_incidencia_datos']);
}

try {
    $stmtCat = $pdo->prepare('SELECT id, nombre FROM categorias WHERE activa = 1 ORDER BY nombre ASC');
    $stmtCat->execute();
    $categorias = $stmtCat->fetchAll();
} catch (PDOException $e) {
    error_log('Error cargando categorías en nueva.php: ' . $e->getMessage());
    $errores[] = 'No se han podido cargar las categorías.';
}

$prioridadesValidas = ['baja', 'media', 'alta', 'critica'];
$tokenCsrf = obtenerTokenCsrf();

require_once __DIR__ . '/../../app/includes/cabecera.php';
?>
<section class="formulario-incidencia">
    <h1>Registrar nueva incidencia</h1>

    <?php foreach ($errores as $error): ?>
        <div class="alerta alerta-error">
            <p><?= e($error) ?></p>
        </div>
    <?php endforeach; ?>

    <form method="post" action="/incidencias/guardar.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">

        <div class="campo">
            <label for="titulo">Título</label>
            <input id="titulo" name="titulo" type="text" maxlength="150" value="<?= e($datosPrevios['titulo']) ?>" required>
        </div>

        <div class="campo">
            <label for="categoria_id">Categoría</label>
            <select id="categoria_id" name="categoria_id" required>
                <option value="">Selecciona una categoría</option>
                <?php foreach ($categorias as $cat): ?>
                    <?php $idCat = (string) $cat['id']; ?>
                    <option value="<?= e($idCat) ?>" <?= $datosPrevios['categoria_id'] === $idCat ? 'selected' : '' ?>>
                        <?= e((string) $cat['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="prioridad">Prioridad</label>
            <select id="prioridad" name="prioridad" required>
                <?php foreach ($prioridadesValidas as $prio): ?>
                    <option value="<?= e($prio) ?>" <?= $datosPrevios['prioridad'] === $prio ? 'selected' : '' ?>>
                        <?= e(ucfirst($prio)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" rows="5" maxlength="5000" required><?= e($datosPrevios['descripcion']) ?></textarea>
        </div>

        <button type="submit">Guardar incidencia</button>
        <a class="boton boton-secundario" href="/incidencias/listado.php">Cancelar</a>
    </form>
</section>
<?php
require_once __DIR__ . '/../../app/includes/pie.php';