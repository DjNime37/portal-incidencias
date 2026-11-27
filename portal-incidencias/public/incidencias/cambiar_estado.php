<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

exigirRol('tecnico', 'administrador');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    redirigir('/incidencias/listado.php');
}

if (!verificarTokenCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Token CSRF no válido.');
}

$incidenciaId = validarEnteroPositivo($_POST['incidencia_id'] ?? null);
$nuevoEstado = limpiarTexto($_POST['estado'] ?? null);
$nota = limpiarTexto($_POST['nota'] ?? null);
$estadosPermitidos = ['abierta', 'en_proceso', 'resuelta', 'cerrada'];

if ($incidenciaId === null || !in_array($nuevoEstado, $estadosPermitidos, true)) {
    http_response_code(400);
    exit('Datos de cambio de estado no válidos.');
}

if (mb_strlen($nota, 'UTF-8') > 255) {
    $nota = mb_substr($nota, 0, 255, 'UTF-8');
}

$rol = rolActual() ?? 'tecnico';
$usuarioId = usuarioIdActual() ?? 0;

try {
    $stmt = $pdo->prepare('SELECT id, estado, tecnico_id FROM incidencias WHERE id = ? LIMIT 1');
    $stmt->execute([$incidenciaId]);
    $incidencia = $stmt->fetch();

    if (!$incidencia) {
        http_response_code(404);
        exit('Incidencia no encontrada.');
    }

    $esAdmin = ($rol === 'administrador');
    $esTecnicoAsignado = ($rol === 'tecnico') && ((int) ($incidencia['tecnico_id'] ?? 0)) === $usuarioId;

    if (!$esAdmin && !$esTecnicoAsignado) {
        http_response_code(403);
        $ruta403 = dirname(__DIR__) . '/errores/403.php';
        if (is_file($ruta403)) {
            require $ruta403;
            exit;
        }
        exit('No tienes permiso para cambiar el estado de esta incidencia.');
    }

    $estadoAnterior = (string) $incidencia['estado'];
    $tecnicoAsignadoId = $incidencia['tecnico_id'] !== null ? (int) $incidencia['tecnico_id'] : null;
    $notaFinal = $nota !== '' ? $nota : sprintf('Cambio de estado de %s a %s', $estadoAnterior, $nuevoEstado);

    $pdo->beginTransaction();

    $stmtUpd = $pdo->prepare('UPDATE incidencias SET estado = ? WHERE id = ?');
    $stmtUpd->execute([$nuevoEstado, $incidenciaId]);

    $stmtHist = $pdo->prepare(
        'INSERT INTO historial_estados (incidencia_id, autor_id, estado_anterior, estado_nuevo, tecnico_asignado_id, nota)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmtHist->execute([
        $incidenciaId,
        $usuarioId,
        $estadoAnterior,
        $nuevoEstado,
        $tecnicoAsignadoId,
        $notaFinal,
    ]);

    $pdo->commit();

    iniciarSesionSegura();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    redirigir('/incidencias/ver.php?id=' . $incidenciaId . '&estado=ok');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error en cambiar_estado.php: ' . $e->getMessage());
    http_response_code(500);
    exit('No se ha podido actualizar el estado de la incidencia.');
}