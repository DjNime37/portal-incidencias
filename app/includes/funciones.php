<?php

declare(strict_types=1);

function e(?string $valor): string
{
    return htmlspecialchars($valor ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function urlBase(): string
{
    if (defined('APP_BASE_PATH') && is_string(APP_BASE_PATH) && APP_BASE_PATH !== '') {
        $base = '/' . trim(str_replace('\\', '/', APP_BASE_PATH), '/');
        return $base === '/' ? '' : $base;
    }

    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

    if (preg_match('#^(.*?/public)(?:/|$)#', $script, $matches)) {
        return $matches[1];
    }

    return '';
}

function ruta(string $ruta = ''): string
{
    if (preg_match('#^https?://#i', $ruta)) {
        return $ruta;
    }

    $base = urlBase();
    $limpia = ltrim($ruta, '/');

    if ($limpia === '') {
        return $base === '' ? '/' : $base . '/';
    }

    return ($base === '' ? '' : $base) . '/' . $limpia;
}

function redirigir(string $ruta): never
{
    $destino = preg_match('#^https?://#i', $ruta) ? $ruta : ruta($ruta);
    $destinoLimpio = str_replace(["\r", "\n"], '', $destino);
    header('Location: ' . $destinoLimpio);
    exit;
}

function asegurarSesionCsrf(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (function_exists('iniciarSesionSegura')) {
        iniciarSesionSegura();
        return;
    }

    session_start();
}

function obtenerTokenCsrf(): string
{
    asegurarSesionCsrf();

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verificarTokenCsrf(?string $token): bool
{
    asegurarSesionCsrf();

    $sesionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sesionToken) || $sesionToken === '' || !is_string($token) || $token === '') {
        return false;
    }

    return hash_equals($sesionToken, $token);
}

function limpiarTexto(?string $valor): string
{
    return trim($valor ?? '');
}

function validarEnteroPositivo(mixed $valor): ?int
{
    $entero = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $entero === false ? null : (int) $entero;
}