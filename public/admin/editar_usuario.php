<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

exigirRol('administrador');

$usuarioId = validarEnteroPositivo($_GET['id'] ?? $_POST['usuario_id'] ?? null);
if ($usuarioId === null) {
    http_response_code(400);
    exit('Identificador de usuario no válido.');
}

$adminActualId = usuarioIdActual() ?? 0;
$rolesPermitidos = ['empleado', 'tecnico', 'administrador'];
$errores = [];
$actualizado = false;

try {
    $stmt = $pdo->prepare('SELECT id, nombre, email, rol, activo FROM usuarios WHERE id = ? LIMIT 1');
    $stmt->execute([$usuarioId]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        http_response_code(404);
        $ruta404 = dirname(__DIR__) . '/errores/404.php';
        if (is_file($ruta404)) {
            require $ruta404;
            exit;
        }
        exit('Usuario no encontrado.');
    }
} catch (PDOException $e) {
    error_log('Error cargando editar_usuario.php: ' . $e->getMessage());
    http_response_code(500);
    exit('No se ha podido cargar el usuario.');
}

$nombre = (string) $usuario['nombre'];
$email = (string) $usuario['email'];
$rol = (string) $usuario['rol'];
$activo = (int) $usuario['activo'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token CSRF no válido. Recarga la página e inténtalo de nuevo.';
    }

    $nombre = limpiarTexto($_POST['nombre'] ?? null);
    $email = mb_strtolower(limpiarTexto($_POST['email'] ?? null), 'UTF-8');
    $rolPost = limpiarTexto($_POST['rol'] ?? null);
    $activoPost = isset($_POST['activo']) && (string) $_POST['activo'] === '1' ? 1 : 0;
    $nuevaPassword = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if ($nombre === '' || mb_strlen($nombre, 'UTF-8') < 2 || mb_strlen($nombre, 'UTF-8') > 100) {
        $errores[] = 'El nombre debe tener entre 2 y 100 caracteres.';
    }

    if ($email === '' || mb_strlen($email, 'UTF-8') > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Introduce un correo electrónico válido.';
    }

    if (!in_array($rolPost, $rolesPermitidos, true)) {
        $errores[] = 'El rol seleccionado no es válido.';
    } else {
        $rol = $rolPost;
    }

    if ($usuarioId === $adminActualId && ($rol !== 'administrador' || $activoPost !== 1)) {
        $errores[] = 'No puedes quitar tu propio rol de administrador ni desactivar tu cuenta.';
    }

    if ($nuevaPassword !== '' && (strlen($nuevaPassword) < 8 || strlen($nuevaPassword) > 255)) {
        $errores[] = 'Si indicas una nueva contraseña, debe tener entre 8 y 255 caracteres.';
    }

    if ($errores === []) {
        try {
            $stmtDup = $pdo->prepare('SELECT id FROM usuarios WHERE LOWER(email) = ? AND id <> ? LIMIT 1');
            $stmtDup->execute([$email, $usuarioId]);
            if ($stmtDup->fetch()) {
                $errores[] = 'Ese correo electrónico ya está en uso por otro usuario.';
            }
        } catch (PDOException $e) {
            error_log('Error comprobando email duplicado en editar_usuario.php: ' . $e->getMessage());
            $errores[] = 'No se ha podido validar el correo electrónico.';
        }
    }

    if ($errores === []) {
        try {
            if ($nuevaPassword !== '') {
                $hash = password_hash($nuevaPassword, PASSWORD_DEFAULT);
                $stmtUpd = $pdo->prepare(
                    'UPDATE usuarios SET nombre = ?, email = ?, rol = ?, activo = ?, password_hash = ? WHERE id = ?'
                );
                $stmtUpd->execute([$nombre, $email, $rol, $activoPost, $hash, $usuarioId]);
            } else {
                $stmtUpd = $pdo->prepare(
                    'UPDATE usuarios SET nombre = ?, email = ?, rol = ?, activo = ? WHERE id = ?'
                );
                $stmtUpd->execute([$nombre, $email, $rol, $activoPost, $usuarioId]);
            }

            $activo = $activoPost;
            iniciarSesionSegura();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $actualizado = true;
        } catch (PDOException $e) {
            error_log('Error actualizando usuario en editar_usuario.php: ' . $e->getMessage());
            $errores[] = 'No se han podido guardar los cambios del usuario.';
        }
    }
}

$tokenCsrf = obtenerTokenCsrf();
$tituloPagina = 'Editar usuario #' . (string) $usuarioId;

require_once __DIR__ . '/../../app/includes/cabecera.php';
?>
<section class="formulario-admin">
    <p><a href="<?= e(ruta('admin/usuarios.php')) ?>">&larr; Volver a usuarios</a></p>
    <h1>Editar usuario #<?= e((string) $usuarioId) ?></h1>

    <?php if ($actualizado): ?>
        <div class="alerta alerta-exito"><p>Datos del usuario actualizados correctamente.</p></div>
    <?php endif; ?>

    <?php foreach ($errores as $error): ?>
        <div class="alerta alerta-error"><p><?= e($error) ?></p></div>
    <?php endforeach; ?>

    <form method="post" action="<?= e(ruta('admin/editar_usuario.php?id=' . $usuarioId)) ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
        <input type="hidden" name="usuario_id" value="<?= e((string) $usuarioId) ?>">

        <div class="campo">
            <label for="nombre">Nombre</label>
            <input id="nombre" name="nombre" type="text" maxlength="100" value="<?= e($nombre) ?>" required>
        </div>

        <div class="campo">
            <label for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" maxlength="150" value="<?= e($email) ?>" required>
        </div>

        <div class="campo">
            <label for="rol">Rol</label>
            <select id="rol" name="rol" required>
                <?php foreach ($rolesPermitidos as $r): ?>
                    <option value="<?= e($r) ?>" <?= $rol === $r ? 'selected' : '' ?>><?= e($r) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="activo">Estado de la cuenta</label>
            <select id="activo" name="activo" required>
                <option value="1" <?= $activo === 1 ? 'selected' : '' ?>>Activo</option>
                <option value="0" <?= $activo === 0 ? 'selected' : '' ?>>Inactivo</option>
            </select>
        </div>

        <div class="campo">
            <label for="password">Nueva contraseña (dejar en blanco para mantener la actual)</label>
            <input id="password" name="password" type="password" minlength="8" maxlength="255">
        </div>

        <button type="submit">Guardar usuario</button>
    </form>
</section>
<?php
require_once __DIR__ . '/../../app/includes/pie.php';