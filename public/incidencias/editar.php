<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

exigirRol('empleado', 'tecnico', 'administrador');

$incidenciaId = validarEnteroPositivo($_GET['id'] ?? $_POST['incidencia_id'] ?? null);
if ($incidenciaId === null) {
    http_response_code(400);
    exit('Identificador de incidencia no válido.');
}

$rol = rolActual() ?? 'empleado';
$usuarioId = usuarioIdActual() ?? 0;
$errores = [];

try {
    $stmt = $pdo->prepare(
        'SELECT id, titulo, descripcion, estado, prioridad, categoria_id, autor_id, tecnico_id
         FROM incidencias WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$incidenciaId]);
    $incidencia = $stmt->fetch();

    if (!$incidencia) {
        http_response_code(404);
        $ruta404 = dirname(__DIR__) . '/errores/404.php';
        if (is_file($ruta404)) {
            require $ruta404;
            exit;
        }
        exit('Incidencia no encontrada.');
    }

    $esAdmin = ($rol === 'administrador');
    $esAutor = ((int) $incidencia['autor_id']) === $usuarioId;
    $puedeEditar = $esAdmin || ($esAutor && (string) $incidencia['estado'] === 'abierta');

    if (!$puedeEditar) {
        http_response_code(403);
        $ruta403 = dirname(__DIR__) . '/errores/403.php';
        if (is_file($ruta403)) {
            require $ruta403;
            exit;
        }
        exit('No tienes permiso para editar esta incidencia en su estado actual.');
    }

    $stmtCat = $pdo->prepare('SELECT id, nombre FROM categorias WHERE activa = 1 ORDER BY nombre ASC');
    $stmtCat->execute();
    $categorias = $stmtCat->fetchAll();
} catch (PDOException $e) {
    error_log('Error cargando editar.php: ' . $e->getMessage());
    http_response_code(500);
    exit('No se ha podido cargar la incidencia para edición.');
}

$titulo = (string) $incidencia['titulo'];
$descripcion = (string) $incidencia['descripcion'];
$prioridad = (string) $incidencia['prioridad'];
$categoriaId = (int) $incidencia['categoria_id'];
$prioridadesPermitidas = ['baja', 'media', 'alta', 'critica'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token CSRF no válido. Recarga la página e inténtalo de nuevo.';
    }

    $titulo = limpiarTexto($_POST['titulo'] ?? null);
    $descripcion = limpiarTexto($_POST['descripcion'] ?? null);
    $prioridad = limpiarTexto($_POST['prioridad'] ?? null);
    $categoriaIdPost = validarEnteroPositivo($_POST['categoria_id'] ?? null);

    if ($titulo === '' || mb_strlen($titulo, 'UTF-8') < 4 || mb_strlen($titulo, 'UTF-8') > 150) {
        $errores[] = 'El título debe tener entre 4 y 150 caracteres.';
    }

    if ($descripcion === '' || mb_strlen($descripcion, 'UTF-8') < 10 || mb_strlen($descripcion, 'UTF-8') > 5000) {
        $errores[] = 'La descripción debe tener entre 10 y 5000 caracteres.';
    }

    if (!in_array($prioridad, $prioridadesPermitidas, true)) {
        $errores[] = 'La prioridad seleccionada no es válida.';
    }

    if ($categoriaIdPost === null) {
        $errores[] = 'Debes seleccionar una categoría válida.';
    } else {
        $categoriaId = $categoriaIdPost;
        try {
            $stmtValCat = $pdo->prepare('SELECT id FROM categorias WHERE id = ? AND activa = 1 LIMIT 1');
            $stmtValCat->execute([$categoriaId]);
            if (!$stmtValCat->fetch()) {
                $errores[] = 'La categoría seleccionada no existe o no está activa.';
            }
        } catch (PDOException $e) {
            error_log('Error validando categoría en editar.php: ' . $e->getMessage());
            $errores[] = 'No se ha podido validar la categoría.';
        }
    }

    if ($errores === []) {
        try {
            $pdo->beginTransaction();

            $stmtUpd = $pdo->prepare(
                'UPDATE incidencias
                 SET titulo = ?, descripcion = ?, prioridad = ?, categoria_id = ?
                 WHERE id = ?'
            );
            $stmtUpd->execute([$titulo, $descripcion, $prioridad, $categoriaId, $incidenciaId]);

            $estadoActual = (string) $incidencia['estado'];
            $tecnicoActual = $incidencia['tecnico_id'] !== null ? (int) $incidencia['tecnico_id'] : null;

            $stmtHist = $pdo->prepare(
                'INSERT INTO historial_estados (incidencia_id, autor_id, estado_anterior, estado_nuevo, tecnico_asignado_id, nota)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmtHist->execute([
                $incidenciaId,
                $usuarioId,
                $estadoActual,
                $estadoActual,
                $tecnicoActual,
                'Datos de la incidencia actualizados',
            ]);

            $pdo->commit();

            iniciarSesionSegura();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            redirigir('incidencias/ver.php?id=' . $incidenciaId . '&editada=1');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Error al actualizar incidencia en editar.php: ' . $e->getMessage());
            $errores[] = 'No se han podido guardar los cambios.';
        }
    }
}

$tokenCsrf = obtenerTokenCsrf();
$tituloPagina = 'Editar incidencia #' . (string) $incidenciaId;

require_once __DIR__ . '/../../app/includes/cabecera.php';
?>
<section class="formulario-incidencia">
    <p><a href="<?= e(ruta('incidencias/ver.php?id=' . $incidenciaId)) ?>">&larr; Volver al detalle</a></p>
    <h1>Editar incidencia #<?= e((string) $incidenciaId) ?></h1>

    <?php foreach ($errores as $error): ?>
        <div class="alerta alerta-error">
            <p><?= e($error) ?></p>
        </div>
    <?php endforeach; ?>

    <form method="post" action="<?= e(ruta('incidencias/editar.php?id=' . $incidenciaId)) ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
        <input type="hidden" name="incidencia_id" value="<?= e((string) $incidenciaId) ?>">

        <div class="campo">
            <label for="titulo">Título</label>
            <input id="titulo" name="titulo" type="text" maxlength="150" value="<?= e($titulo) ?>" required>
        </div>

        <div class="campo">
            <label for="categoria_id">Categoría</label>
            <select id="categoria_id" name="categoria_id" required>
                <?php foreach ($categorias as $cat): ?>
                    <?php $idCat = (int) $cat['id']; ?>
                    <option value="<?= e((string) $idCat) ?>" <?= $categoriaId === $idCat ? 'selected' : '' ?>>
                        <?= e((string) $cat['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="prioridad">Prioridad</label>
            <select id="prioridad" name="prioridad" required>
                <?php foreach ($prioridadesPermitidas as $prio): ?>
                    <option value="<?= e($prio) ?>" <?= $prioridad === $prio ? 'selected' : '' ?>>
                        <?= e(ucfirst($prio)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="descripcion">Descripción</label>
            <textarea id="descripcion" name="descripcion" rows="5" maxlength="5000" required><?= e($descripcion) ?></textarea>
        </div>

        <button type="submit">Guardar cambios</button>
        <a class="boton boton-secundario" href="<?= e(ruta('incidencias/ver.php?id=' . $incidenciaId)) ?>">Cancelar</a>
    </form>
</section>
<?php
require_once __DIR__ . '/../../app/includes/pie.php';