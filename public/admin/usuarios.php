<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

exigirRol('administrador');

$tituloPagina = 'Gestión de usuarios';
$adminActualId = usuarioIdActual() ?? 0;
$errores = [];
$mensajeExito = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token CSRF no válido. Recarga la página e inténtalo de nuevo.';
    }

    $objetivoId = validarEnteroPositivo($_POST['usuario_id'] ?? null);
    $nuevoEstado = isset($_POST['activo']) && (string) $_POST['activo'] === '1' ? 1 : 0;

    if ($objetivoId === null) {
        $errores[] = 'Usuario no válido.';
    } elseif ($objetivoId === $adminActualId && $nuevoEstado === 0) {
        $errores[] = 'No puedes desactivar tu propia cuenta de administrador.';
    }

    if ($errores === [] && $objetivoId !== null) {
        try {
            $stmtUpd = $pdo->prepare('UPDATE usuarios SET activo = ? WHERE id = ?');
            $stmtUpd->execute([$nuevoEstado, $objetivoId]);

            iniciarSesionSegura();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $mensajeExito = $nuevoEstado === 1
                ? 'Usuario activado correctamente.'
                : 'Usuario desactivado correctamente.';
        } catch (PDOException $e) {
            error_log('Error actualizando estado de usuario en admin/usuarios.php: ' . $e->getMessage());
            $errores[] = 'No se ha podido actualizar el estado del usuario.';
        }
    }
}

$usuarios = [];
try {
    $stmt = $pdo->prepare(
        'SELECT id, nombre, email, rol, activo, creado_en
         FROM usuarios
         ORDER BY id ASC'
    );
    $stmt->execute();
    $usuarios = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Error listando usuarios en admin/usuarios.php: ' . $e->getMessage());
    $errores[] = 'No se ha podido cargar el listado de usuarios.';
}

$tokenCsrf = obtenerTokenCsrf();
require_once __DIR__ . '/../../app/includes/cabecera.php';
?>
<section class="gestion-usuarios">
    <h1>Gestión de usuarios</h1>

    <?php if ($mensajeExito !== ''): ?>
        <div class="alerta alerta-exito"><p><?= e($mensajeExito) ?></p></div>
    <?php endif; ?>

    <?php foreach ($errores as $error): ?>
        <div class="alerta alerta-error"><p><?= e($error) ?></p></div>
    <?php endforeach; ?>

    <table class="tabla-datos">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Correo electrónico</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Alta</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($usuarios as $usr): ?>
                <?php
                $idUsr = (int) $usr['id'];
                $estaActivo = (int) $usr['activo'] === 1;
                $esMismoAdmin = ($idUsr === $adminActualId);
                ?>
                <tr>
                    <td><?= e((string) $idUsr) ?></td>
                    <td><?= e((string) $usr['nombre']) ?></td>
                    <td><?= e((string) $usr['email']) ?></td>
                    <td><?= e((string) $usr['rol']) ?></td>
                    <td><?= $estaActivo ? 'Activo' : 'Inactivo' ?></td>
                    <td><?= e((string) $usr['creado_en']) ?></td>
                    <td>
                        <a href="<?= e(ruta('admin/editar_usuario.php?id=' . $idUsr)) ?>">Editar</a>

                        <?php if (!$esMismoAdmin): ?>
                            <form method="post" action="<?= e(ruta('admin/usuarios.php')) ?>" class="form-inline">
                                <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">
                                <input type="hidden" name="usuario_id" value="<?= e((string) $idUsr) ?>">
                                <input type="hidden" name="activo" value="<?= $estaActivo ? '0' : '1' ?>">
                                <button type="submit"><?= $estaActivo ? 'Desactivar' : 'Activar' ?></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php
require_once __DIR__ . '/../../app/includes/pie.php';