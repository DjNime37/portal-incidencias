<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

// Permitimos acceder a empleados, técnicos y administradores.
exigirRol('empleado', 'tecnico', 'administrador');

// Comprobamos que el formulario se haya enviado mediante POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    redirigir('/incidencias/nueva.php');
}

// Iniciamos la sesión segura.
iniciarSesionSegura();

// Inicializamos los errores.
$errores = [];

// Recuperamos y limpiamos los datos enviados por el formulario.
$titulo = limpiarTexto($_POST['titulo'] ?? null);
$descripcion = limpiarTexto($_POST['descripcion'] ?? null);
$prioridad = limpiarTexto($_POST['prioridad'] ?? null);
$categoriaId = validarEnteroPositivo($_POST['categoria_id'] ?? null);

// Recuperamos el identificador del usuario autenticado.
$autorId = usuarioIdActual() ?? 0;

// Guardamos los datos para recuperar el formulario si hay errores.
$datosFormulario = [
    'titulo'       => $titulo,
    'categoria_id' => $categoriaId !== null ? (string) $categoriaId : '',
    'prioridad'    => $prioridad !== '' ? $prioridad : 'media',
    'descripcion'  => $descripcion,
];

// Comprobamos la protección CSRF.
if (!verificarTokenCsrf($_POST['csrf_token'] ?? null)) {
    $errores[] = 'Token CSRF no válido. Recarga el formulario e inténtalo de nuevo.';
}

// Validamos el título.
if (
    $titulo === '' ||
    mb_strlen($titulo, 'UTF-8') < 4 ||
    mb_strlen($titulo, 'UTF-8') > 150
) {
    $errores[] = 'El título debe tener entre 4 y 150 caracteres.';
}

// Validamos la descripción.
if (
    $descripcion === '' ||
    mb_strlen($descripcion, 'UTF-8') < 10 ||
    mb_strlen($descripcion, 'UTF-8') > 5000
) {
    $errores[] = 'La descripción debe tener entre 10 y 5000 caracteres.';
}

// Comprobamos que la prioridad sea válida.
$prioridadesPermitidas = ['baja', 'media', 'alta', 'critica'];

if (!in_array($prioridad, $prioridadesPermitidas, true)) {
    $errores[] = 'La prioridad seleccionada no es válida.';
}

// Comprobamos que la categoría exista.
if ($categoriaId === null) {

    $errores[] = 'Debes seleccionar una categoría válida.';

} else {

    try {

        // Consultamos utilizando la clave primaria real de categorias.
        $stmtCat = $pdo->prepare(
            'SELECT id_categoria
             FROM categorias
             WHERE id_categoria = ?
             LIMIT 1'
        );

        $stmtCat->execute([$categoriaId]);

        if (!$stmtCat->fetch(PDO::FETCH_ASSOC)) {
            $errores[] = 'La categoría seleccionada no existe.';
        }

    } catch (PDOException $e) {

        error_log('Error validando categoría: ' . $e->getMessage());

        $errores[] = 'No se ha podido comprobar la categoría.';
    }
}

// Comprobamos que exista un usuario autenticado.
if ($autorId <= 0) {
    $errores[] = 'Sesión de usuario no válida.';
}

// Si hay errores, recuperamos los datos y volvemos al formulario.
if ($errores !== []) {

    $_SESSION['form_incidencia_errores'] = $errores;
    $_SESSION['form_incidencia_datos'] = $datosFormulario;

    redirigir('/incidencias/nueva.php');
}

// Guardamos la incidencia y su primer registro histórico.
try {

    // Iniciamos una transacción para garantizar ambas operaciones.
    $pdo->beginTransaction();

    // El identificador 1 corresponde al estado Abierta.
    $estadoInicial = 1;

    // Insertamos la incidencia utilizando las columnas reales.
    $stmtIns = $pdo->prepare(
        'INSERT INTO incidencias
        (
            titulo,
            descripcion,
            id_categoria,
            id_estado,
            id_creador,
            id_tecnico,
            prioridad,
            fecha_creacion
        )
        VALUES (?, ?, ?, ?, ?, NULL, ?, NOW())'
    );

    $stmtIns->execute([
        $titulo,
        $descripcion,
        $categoriaId,
        $estadoInicial,
        $autorId,
        $prioridad
    ]);

    // Recuperamos el identificador de la incidencia creada.
    $incidenciaId = (int) $pdo->lastInsertId();

    // Comprobamos que MySQL haya generado el identificador.
    if ($incidenciaId <= 0) {
        throw new RuntimeException('No se ha obtenido el identificador de la incidencia.');
    }

    // Registramos el estado inicial en el historial.
    $stmtHist = $pdo->prepare(
        'INSERT INTO historial_estados
        (
            id_incidencia,
            id_estado_anterior,
            id_estado_nuevo,
            id_usuario,
            fecha,
            observacion
        )
        VALUES (?, NULL, ?, ?, NOW(), ?)'
    );

    $stmtHist->execute([
        $incidenciaId,
        $estadoInicial,
        $autorId,
        'Incidencia creada'
    ]);

    // Confirmamos la incidencia y su registro histórico.
    $pdo->commit();

    // Generamos un nuevo token CSRF.
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    // Volvemos al listado indicando que se ha creado una incidencia.
    redirigir('/incidencias/listado.php?creada=1');

} catch (Throwable $e) {

    // Deshacemos las operaciones si alguna ha fallado.
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Guardamos el error técnico en el registro de PHP.
    error_log('Error al guardar incidencia: ' . $e->getMessage());

    // Mostramos un mensaje controlado al usuario.
    $_SESSION['form_incidencia_errores'] = [
        'No se ha podido guardar la incidencia en este momento.'
    ];

    $_SESSION['form_incidencia_datos'] = $datosFormulario;

    redirigir('/incidencias/nueva.php');
}
