<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../app/includes/auth.php';
require_once __DIR__ . '/../app/includes/funciones.php';

iniciarSesionSegura();

if (usuarioAutenticado()) {
    redirigir('/incidencias/listado.php');
}

$tituloPagina = 'Iniciar sesión';
$errores = [];
$emailIntroducido = '';
$sesionExpirada = isset($_GET['expirada']) && $_GET['expirada'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarTokenCsrf($_POST['csrf_token'] ?? null)) {
        $errores[] = 'La solicitud no es válida. Vuelve a intentarlo.';
    }

    $emailRaw = limpiarTexto($_POST['email'] ?? null);
    $email = mb_strtolower($emailRaw, 'UTF-8');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $emailIntroducido = $emailRaw;

    if (!$errores && ($email === '' || $password === '')) {
        $errores[] = 'Debes introducir tu correo electrónico y contraseña.';
    }

    if (!$errores) {
        try {
            $stmt = $pdo->prepare(
                'SELECT id, nombre, email, password_hash, rol, activo FROM usuarios WHERE LOWER(email) = ? LIMIT 1'
            );
            $stmt->execute([$email]);
            $usuario = $stmt->fetch();

            if (!$usuario || !is_string($usuario['password_hash']) || !password_verify($password, $usuario['password_hash'])) {
                $errores[] = 'Correo electrónico o contraseña incorrectos.';
            } elseif ((int) $usuario['activo'] !== 1) {
                $errores[] = 'Tu cuenta está desactivada. Contacta con el administrador.';
            } else {
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = (int) $usuario['id'];
                $_SESSION['nombre'] = (string) $usuario['nombre'];
                $_SESSION['email'] = (string) $usuario['email'];
                $_SESSION['rol'] = (string) $usuario['rol'];
                $_SESSION['ultima_actividad'] = time();
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                if ($_SESSION['rol'] === 'administrador') {
                    redirigir('/admin/panel.php');
                }
                if ($_SESSION['rol'] === 'tecnico') {
                    redirigir('/tecnico/asignadas.php');
                }
                redirigir('/incidencias/listado.php');
            }
        } catch (PDOException $e) {
            error_log('Error en login.php: ' . $e->getMessage());
            $errores[] = 'No se ha podido iniciar sesión en este momento.';
        }
    }
}

$tokenCsrf = obtenerTokenCsrf();
require_once __DIR__ . '/../app/includes/cabecera.php';
?>
<section class="formulario-acceso">
    <h1>Iniciar sesión</h1>

    <?php if ($sesionExpirada): ?>
        <div class="alerta alerta-aviso">
            <p>Tu sesión ha finalizado por inactividad. Inicia sesión de nuevo para continuar.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($errores as $error): ?>
        <div class="alerta alerta-error">
            <p><?= e($error) ?></p>
        </div>
    <?php endforeach; ?>

    <form method="post" action="/login.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($tokenCsrf) ?>">

        <div class="campo">
            <label for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" value="<?= e($emailIntroducido) ?>" required>
        </div>

        <div class="campo">
            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" required>
        </div>

        <button type="submit">Entrar</button>
    </form>

    <p>¿No tienes cuenta? <a href="/registro.php">Regístrate aquí</a>.</p>
</section>
<?php
require_once __DIR__ . '/../app/includes/pie.php';