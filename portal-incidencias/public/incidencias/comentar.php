<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

exigirRol('empleado', 'tecnico', 'administrador');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    redirigir('/incidencias/listado.php');
}

if (!verificarTokenCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Token CSRF no válido.');
}

$incidenciaId = validarEnteroPositivo($_POST['incidencia_id'] ?? null);
$contenido = limpiarTexto($_POST['contenido'] ?? null);

if ($incidenciaId === null) {
    http_response_code(400);
    exit('Identificador de incidencia no válido.');
}

if ($contenido === '' || mb_strlen($contenido, 'UTF-8') < 2 || mb_strlen($contenido, 'UTF-8') > 2000) {
    http_response_code(400);
    exit('El comentario debe tener entre 2 y 2000 caracteres.');
}

$rol = rolActual() ?? 'empleado';
$usuarioId = usuarioIdActual() ?? 0;

try {
    $stmt = $pdo->prepare('SELECT id, autor_id, tecnico_id FROM incidencias WHERE id = ? LIMIT 1');
    $stmt->execute([$incidenciaId]);
    $incidencia = $stmt->fetch();

    if (!$incidencia) {
        http_response_code(404);
        exit('Incidencia no encontrada.');
    }

    $esAdmin = ($rol === 'administrador');
    $esAutor = ((int) $incidencia['autor_id']) === $usuarioId;
    $esTecnicoAsignado = ($rol === 'tecnico') && ((int) ($incidencia['tecnico_id'] ?? 0)) === $usuarioId;

    if (!$esAdmin && !$esAutor && !$esTecnicoAsignado) {
        http_response_code(403);
        $ruta403 = dirname(__DIR__) . '/errores/403.php';
        if (is_file($ruta403)) {
            require $ruta403;
            exit;
        }
        exit('No tienes permiso para comentar en esta incidencia.');
    }

    $stmtIns = $pdo->prepare(
        'INSERT INTO comentarios (incidencia_id, autor_id, contenido) VALUES (?, ?, ?)'
    );
    $stmtIns->execute([$incidenciaId, $usuarioId, $contenido]);

    iniciarSesionSegura();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    redirigir('/incidencias/ver.php?id=' . $incidenciaId . '&comentario=ok');
} catch (PDOException $e) {
    error_log('Error en comentar.php: ' . $e->getMessage());
    http_response_code(500);
    exit('No se ha podido registrar el comentario.');
}