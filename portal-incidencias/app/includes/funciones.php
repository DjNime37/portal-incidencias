<?php

declare(strict_types=1);

function e(?string $valor): string
{
    return htmlspecialchars($valor ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirigir(string $ruta): never
{
    header('Location: ' . $ruta);
    exit;
}

function obtenerTokenCsrf(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verificarTokenCsrf(?string $token): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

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