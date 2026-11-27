<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

exigirRol('empleado', 'tecnico', 'administrador');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    redirigir('/incidencias/nueva.php');
}

iniciarSesionSegura();

$errores = [];
$titulo = limpiarTexto($_POST['titulo'] ?? null);
$descripcion = limpiarTexto($_POST['descripcion'] ?? null);
$prioridad = limpiarTexto($_POST['prioridad'] ?? null);
$categoriaId = validarEnteroPositivo($_POST['categoria_id'] ?? null);
$autorId = usuarioIdActual() ?? 0;

$datosFormulario = [
    'titulo'       => $titulo,
    'categoria_id' => $categoriaId !== null ? (string) $categoriaId : '',
    'prioridad'    => $prioridad !== '' ? $prioridad : 'media',
    'descripcion'  => $descripcion,
];

if (!verificarTokenCsrf($_POST['csrf_token'] ?? null)) {
    $errores[] = 'Token CSRF no válido. Recarga el formulario e inténtalo de nuevo.';
}

if ($titulo === '' || mb_strlen($titulo, 'UTF-8') < 4 || mb_strlen($titulo, 'UTF-8') > 150) {
    $errores[] = 'El título debe tener entre 4 y 150 caracteres.';
}

if ($descripcion === '' || mb_strlen($descripcion, 'UTF-8') < 10 || mb_strlen($descripcion, 'UTF-8') > 5000) {
    $errores[] = 'La descripción debe tener entre 10 y 5000 caracteres.';
}

$prioridadesPermitidas = ['baja', 'media', 'alta', 'critica'];
if (!in_array($prioridad, $prioridadesPermitidas, true)) {
    $errores[] = 'La prioridad seleccionada no es válida.';
}

if ($categoriaId === null) {
    $errores[] = 'Debes seleccionar una categoría válida.';
} else {
    try {
        $stmtCat = $pdo->prepare('SELECT id FROM categorias WHERE id = ? AND activa = 1 LIMIT 1');
        $stmtCat->execute([$categoriaId]);
        if (!$stmtCat->fetch()) {
            $errores[] = 'La categoría seleccionada no existe o no está activa.';
        }
    } catch (PDOException $e) {
        error_log('Error validando categoría en guardar.php: ' . $e->getMessage());
        $errores[] = 'No se ha podido comprobar la categoría.';
    }
}

if ($autorId <= 0) {
    $errores[] = 'Sesión de usuario no válida.';
}

if ($errores !== []) {
    $_SESSION['form_incidencia_errores'] = $errores;
    $_SESSION['form_incidencia_datos'] = $datosFormulario;
    redirigir('/incidencias/nueva.php');
}

try {
    $pdo->beginTransaction();

    $estadoInicial = 'abierta';
    $stmtIns = $pdo->prepare(
        'INSERT INTO incidencias (titulo, descripcion, estado, prioridad, categoria_id, autor_id, tecnico_id)
         VALUES (?, ?, ?, ?, ?, ?, NULL)'
    );
    $stmtIns->execute([$titulo, $descripcion, $estadoInicial, $prioridad, $categoriaId, $autorId]);

    $incidenciaId = (int) $pdo->lastInsertId();

    $stmtHist = $pdo->prepare(
        'INSERT INTO historial_estados (incidencia_id, autor_id, estado_anterior, estado_nuevo, tecnico_asignado_id, nota)
         VALUES (?, ?, NULL, ?, NULL, ?)'
    );
    $stmtHist->execute([$incidenciaId, $autorId, $estadoInicial, 'Incidencia creada']);

    $pdo->commit();

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    redirigir('/incidencias/listado.php?creada=1');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error al guardar incidencia en guardar.php: ' . $e->getMessage());
    $_SESSION['form_incidencia_errores'] = ['No se ha podido guardar la incidencia en este momento.'];
    $_SESSION['form_incidencia_datos'] = $datosFormulario;
    redirigir('/incidencias/nueva.php');
}