<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

exigirRol('administrador');

$tituloPagina = 'Gestión de categorías';
$errores = [];
$mensajeExito = '';
$nombreNueva = '';
$descripcionNueva = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token CSRF no válido. Recarga la página e inténtalo de nuevo.';
    }

    $accion = limpiarTexto($_POST['accion'] ?? null);

    if ($errores === [] && $accion === 'crear') {
        $nombreNueva = limpiarTexto($_POST['nombre'] ?? null);
        $descripcionNueva = limpiarTexto($_POST['descripcion'] ?? null);

        if ($nombreNueva === '' || mb_strlen($nombreNueva, 'UTF-8') < 2 || mb_strlen($nombreNueva, 'UTF-8') > 80) {
            $errores[] = 'El nombre de la categoría debe tener entre 2 y 80 caracteres.';
        }

        if (mb_strlen($descripcionNueva, 'UTF-8') > 255) {
            $errores[] = 'La descripción no puede superar los 255 caracteres.';
        }

        if ($errores === []) {
            try {
                $stmtDup = $pdo->prepare('SELECT id FROM categorias WHERE LOWER(nombre) = LOWER(?) LIMIT 1');
                $stmtDup->execute([$nombreNueva]);
                if ($stmtDup->fetch()) {
                    $errores[] = 'Ya existe una categoría con ese nombre.';
                } else {
                    $stmtIns = $pdo->prepare(
                        'INSERT INTO categorias (nombre, descripcion, activa) VALUES (?, ?, 1)'
                    );
                    $stmtIns->execute([
                        $nombreNueva,
                        $descripcionNueva !== '' ? $descripcionNueva : null,
                    ]);

                    iniciarSesionSegura();
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    $mensajeExito = 'Categoría creada correctamente.';
                    $nombreNueva = '';
                    $descripcionNueva = '';
                }
            } catch (PDOException $e) {
                error_log('Error creando categoría en admin/categorias.php: ' . $e->getMessage());
                $errores[] = 'No se ha podido crear la categoría.';
            }
        }
    } elseif ($errores === [] && $accion === 'toggle_activa') {
        $categoriaId = validarEnteroPositivo($_POST['categoria_id'] ?? null);
        $nuevaActiva = isset($_POST['activa']) && (string) $_POST['activa'] === '1' ? 1 : 0;

        if ($categoriaId === null) {
            $errores[] = 'Categoría no válida.';
        } else {
            try {
                $stmtUpd = $pdo->prepare('UPDATE categorias SET activa = ? WHERE id = ?');
                $stmtUpd->execute([$nuevaActiva, $categoriaId]);

                iniciarSesionSegura();
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $mensajeExito = 'Estado de la categoría actualizado.';
            } catch (PDOException $e) {
                error_log('Error actualizando categoría en admin/categorias.php: ' . $e->getMessage());
                $errores[] = 'No se ha podido actualizar la categoría.';
            }
        }
    } elseif ($errores === []) {
        $errores[] = 'Acción no reconocida.';
    }
}

$categorias = [];
try {
    $stmt = $pdo->prepare('SELECT id, nombre, descripcion, activa FROM categorias ORDER BY nombre ASC');
    $stmt->execute();
    $categorias = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Error listando categorías en admin/categorias.php: ' . $e->getMessage());
    $errores[] = 'No se han podido cargar las categorías.';
}

$tokenCsrf = obtenerTokenCsrf();
require_once __DIR__ . '/../../app/includes/cabecera.php';
?>
<section class="gestion-categorias">
    <h1>Gestión de categorías</h1>

    <?php if ($mensajeExito !== ''): ?>
        <div class="alerta alerta-exito"><p><?= e($mensajeExito) ?></p></div>
    <?php endif; ?>

    <?php foreach ($errores as $error): ?>
        <div class="alerta alerta-error"><p><?= e($error) ?></p></div>
    <?php endforeach; ?>

    <section class="crear-categoria">
        <h2>Nueva categoría</h2>
        <form method="post" action="<?= e(ruta('admin/categorias.php')) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
            <input type="hidden" name="accion" value="crear">

            <div class="campo">
                <label for="nombre">Nombre</label>
                <input id="nombre" name="nombre" type="text" maxlength="80" value="<?= e($nombreNueva) ?>" required>
            </div>

            <div class="campo">
                <label for="descripcion">Descripción (opcional)</label>
                <input id="descripcion" name="descripcion" type="text" maxlength="255" value="<?= e($descripcionNueva) ?>">
            </div>

            <button type="submit">Añadir categoría</button>
        </form>
    </section>

    <section class="listado-categorias">
        <h2>Categorías existentes</h2>
        <table class="tabla-datos">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Descripción</th>
                    <th>Estado</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categorias as $cat): ?>
                    <?php
                    $idCat = (int) $cat['id'];
                    $estaActiva = (int) $cat['activa'] === 1;
                    ?>
                    <tr>
                        <td><?= e((string) $idCat) ?></td>
                        <td><?= e((string) $cat['nombre']) ?></td>
                        <td><?= e((string) ($cat['descripcion'] ?? '')) ?></td>
                        <td><?= $estaActiva ? 'Activa' : 'Inactiva' ?></td>
                        <td>
                            <form method="post" action="<?= e(ruta('admin/categorias.php')) ?>" class="form-inline">
                                <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
                                <input type="hidden" name="accion" value="toggle_activa">
                                <input type="hidden" name="categoria_id" value="<?= e((string) $idCat) ?>">
                                <input type="hidden" name="activa" value="<?= $estaActiva ? '0' : '1' ?>">
                                <button type="submit"><?= $estaActiva ? 'Desactivar' : 'Activar' ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</section>
<?php
require_once __DIR__ . '/../../app/includes/pie.php';