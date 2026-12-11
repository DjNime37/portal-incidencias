<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/includes/funciones.php';

iniciarSesionSegura();

// Si el usuario ya está autenticado, no necesita registrarse.
if (usuarioAutenticado()) {
    redirigir('incidencias/listado.php');
}

$tituloPagina = 'Registro de empleado';
$errores = [];
$registroCorrecto = false;
$nombre = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Comprobamos que el formulario contiene un token CSRF válido.
    if (!verificarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'La sesión del formulario no es válida. Recarga la página e inténtalo de nuevo.';
    }

    // Recogemos y limpiamos los datos enviados.
    $nombre = limpiarTexto($_POST['nombre'] ?? null);
    $email = mb_strtolower(limpiarTexto($_POST['email'] ?? null), 'UTF-8');

    $password = is_string($_POST['password'] ?? null)
        ? $_POST['password']
        : '';

    $passwordConfirmacion = is_string($_POST['password_confirmacion'] ?? null)
        ? $_POST['password_confirmacion']
        : '';

    // Validamos el nombre.
    if (
        $nombre === ''
        || mb_strlen($nombre, 'UTF-8') < 2
        || mb_strlen($nombre, 'UTF-8') > 100
    ) {
        $errores[] = 'El nombre debe tener entre 2 y 100 caracteres.';
    }

    // Validamos el correo electrónico.
    if (
        $email === ''
        || mb_strlen($email, 'UTF-8') > 150
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $errores[] = 'Introduce un correo electrónico válido.';
    }

    // Validamos la contraseña y su confirmación.
    if (strlen($password) < 8 || strlen($password) > 255) {
        $errores[] = 'La contraseña debe tener entre 8 y 255 caracteres.';
    } elseif (!hash_equals($password, $passwordConfirmacion)) {
        $errores[] = 'Las contraseñas no coinciden.';
    }

    if (!$errores) {

        try {

            // Comprobamos si el correo ya está registrado.
            $stmtConsulta = $pdo->prepare(
                'SELECT id_usuario
                 FROM usuarios
                 WHERE LOWER(email) = ?
                 LIMIT 1'
            );

            $stmtConsulta->execute([$email]);

            if ($stmtConsulta->fetch()) {

                $errores[] = 'Ya existe una cuenta registrada con ese correo electrónico.';

            } else {

                // Buscamos el identificador del rol empleado en la tabla roles.
                $stmtRol = $pdo->prepare(
                    'SELECT id_rol
                     FROM roles
                     WHERE nombre = ?
                     LIMIT 1'
                );

                $stmtRol->execute(['empleado']);

                $idRol = $stmtRol->fetchColumn();

                // Comprobamos que el rol existe.
                if ($idRol === false) {

                    $errores[] = 'No se ha encontrado el rol de empleado en la base de datos.';

                } else {

                    // Generamos un hash seguro de la contraseña.
                    $hash = password_hash($password, PASSWORD_DEFAULT);

                    // Insertamos el usuario utilizando la estructura real de la tabla.
                    $stmtInsert = $pdo->prepare(
                        'INSERT INTO usuarios
                            (nombre, email, password_hash, id_rol, activo)
                         VALUES (?, ?, ?, ?, 1)'
                    );

                    $stmtInsert->execute([
                        $nombre,
                        $email,
                        $hash,
                        $idRol
                    ]);

                    // Renovamos el token CSRF después del registro.
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    $registroCorrecto = true;

                    // Limpiamos los campos después del registro correcto.
                    $nombre = '';
                    $email = '';
                }
            }

        } catch (PDOException $e) {

            error_log('Error en registro.php: ' . $e->getMessage());

            $errores[] = 'No se ha podido completar el registro en este momento.';
        }
    }
}

// Obtenemos el token CSRF para el formulario.
$tokenCsrf = obtenerTokenCsrf();

require_once __DIR__ . '/../app/includes/cabecera.php';
?>

<section class="formulario-acceso">

    <h1>Registro de empleado</h1>

    <?php if ($registroCorrecto): ?>

        <div class="alerta alerta-exito">
            <p>
                Cuenta creada correctamente.
                Ya puedes <a href="<?= e(ruta('login.php')) ?>">iniciar sesión</a>.
            </p>
        </div>

    <?php endif; ?>

    <?php foreach ($errores as $error): ?>

        <div class="alerta alerta-error">
            <p><?= e($error) ?></p>
        </div>

    <?php endforeach; ?>

    <form method="post" action="<?= e(ruta('registro.php')) ?>" novalidate>

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($tokenCsrf) ?>"
        >

        <div class="campo">
            <label for="nombre">Nombre completo</label>

            <input
                id="nombre"
                name="nombre"
                type="text"
                maxlength="100"
                value="<?= e($nombre) ?>"
                required
            >
        </div>

        <div class="campo">
            <label for="email">Correo electrónico</label>

            <input
                id="email"
                name="email"
                type="email"
                maxlength="150"
                value="<?= e($email) ?>"
                required
            >
        </div>

        <div class="campo">
            <label for="password">Contraseña (mínimo 8 caracteres)</label>

            <input
                id="password"
                name="password"
                type="password"
                minlength="8"
                maxlength="255"
                required
            >
        </div>

        <div class="campo">
            <label for="password_confirmacion">Repetir contraseña</label>

            <input
                id="password_confirmacion"
                name="password_confirmacion"
                type="password"
                minlength="8"
                maxlength="255"
                required
            >
        </div>

        <button type="submit">Crear cuenta</button>

    </form>

    <p>
        ¿Ya tienes cuenta?
        <a href="<?= e(ruta('login.php')) ?>">Inicia sesión aquí</a>.
    </p>

</section>

<?php

require_once __DIR__ . '/../app/includes/pie.php';