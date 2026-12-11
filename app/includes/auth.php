<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/entorno.php';
require_once __DIR__ . '/funciones.php';

function detectarHttps(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }

    $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    return $forwardedProto === 'https';
}

function iniciarSesionSegura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $esHttps = detectarHttps();

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $esHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function destruirSesionCompleta(): void
{
    iniciarSesionSegura();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        $esHttps = detectarHttps();

        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?: '/',
                'domain'   => $params['domain'] ?: '',
                'secure'   => (bool) ($params['secure'] ?? $esHttps),
                'httponly' => true,
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    session_destroy();
}

function usuarioAutenticado(): bool
{
    iniciarSesionSegura();

    if (empty($_SESSION['usuario_id']) || empty($_SESSION['rol'])) {
        return false;
    }

    $maxInactividad = defined('TIEMPO_INACTIVIDAD_MAX') ? (int) TIEMPO_INACTIVIDAD_MAX : 1800;
    if (isset($_SESSION['ultima_actividad']) && (time() - (int) $_SESSION['ultima_actividad']) > $maxInactividad) {
        destruirSesionCompleta();
        redirigir('login.php?expirada=1');
    }

    $_SESSION['ultima_actividad'] = time();
    return true;
}

function exigirLogin(): void
{
    if (!usuarioAutenticado()) {
        redirigir('login.php');
    }
}

function exigirRol(string ...$rolesPermitidos): void
{
    exigirLogin();

    $rolActual = (string) ($_SESSION['rol'] ?? '');
    if (!in_array($rolActual, $rolesPermitidos, true)) {
        http_response_code(403);
        $ruta403 = dirname(__DIR__, 2) . '/public/errores/403.php';
        if (is_file($ruta403)) {
            require $ruta403;
            exit;
        }
        exit('Acceso denegado.');
    }
}

function rolActual(): ?string
{
    iniciarSesionSegura();
    return isset($_SESSION['rol']) ? (string) $_SESSION['rol'] : null;
}

function usuarioIdActual(): ?int
{
    iniciarSesionSegura();
    return isset($_SESSION['usuario_id']) ? (int) $_SESSION['usuario_id'] : null;
}