<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../app/includes/auth.php';
require_once __DIR__ . '/../../app/includes/funciones.php';

// Permitimos acceder a empleados, técnicos y administradores.
exigirRol('empleado', 'tecnico', 'administrador');

// Iniciamos la sesión segura.
iniciarSesionSegura();

$tituloPagina = 'Nueva incidencia';
$categorias = [];
$errores = [];

// Recuperamos los errores de validación guardados en la sesión.
if (!empty($_SESSION['form_incidencia_errores']) && is_array($_SESSION['form_incidencia_errores'])) {
    $errores = array_filter($_SESSION['form_incidencia_errores'], 'is_string');
    unset($_SESSION['form_incidencia_errores']);
}

// Valores iniciales del formulario.
$datosPrevios = [
    'titulo'       => '',
    'categoria_id' => '',
    'prioridad'    => 'media',
    'descripcion'  => '',
];

// Recuperamos los datos anteriores si el formulario tuvo errores.
if (!empty($_SESSION['form_incidencia_datos']) && is_array($_SESSION['form_incidencia_datos'])) {

    foreach ($datosPrevios as $clave => $defecto) {

        if (
            isset($_SESSION['form_incidencia_datos'][$clave]) &&
            is_string($_SESSION['form_incidencia_datos'][$clave])
        ) {
            $datosPrevios[$clave] = $_SESSION['form_incidencia_datos'][$clave];
        }
    }

    unset($_SESSION['form_incidencia_datos']);
}

// Consultamos las categorías disponibles en la base de datos.
try {

    $stmtCat = $pdo->prepare(
        'SELECT id_categoria, nombre
         FROM categorias
         ORDER BY nombre ASC'
    );

    $stmtCat->execute();

    $categorias = $stmtCat->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('Error cargando categorías en nueva.php: ' . $e->getMessage());

    $errores[] = 'No se han podido cargar las categorías: no tienes el rol necesario';
}

// Prioridades permitidas para las incidencias.
$prioridadesValidas = ['baja', 'media', 'alta', 'critica'];

// Generamos el token de seguridad CSRF.
$tokenCsrf = obtenerTokenCsrf();

// Cargamos la cabecera común.
require_once __DIR__ . '/../../app/includes/cabecera.php';

?>

<section class="formulario-incidencia">

    <h1>Registrar nueva incidencia</h1>

    <!-- Mostramos los errores del formulario. -->
    <?php foreach ($errores as $error): ?>

        <div class="alerta alerta-error">
            <p><?= e($error) ?></p>
        </div>

    <?php endforeach; ?>

    <!-- Formulario para registrar una incidencia. -->
    <form method="post" action="<?= e(ruta('incidencias/guardar.php')) ?>" novalidate>

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($tokenCsrf) ?>"
        >

        <!-- Título de la incidencia. -->
        <div class="campo">

            <label for="titulo">Título</label>

            <input
                id="titulo"
                name="titulo"
                type="text"
                maxlength="150"
                value="<?= e($datosPrevios['titulo']) ?>"
                required
            >

        </div>

        <!-- Categorías recuperadas de la base de datos. -->
        <div class="campo">

            <label for="categoria_id">Categoría</label>

            <select id="categoria_id" name="categoria_id" required>

                <option value="">Selecciona una categoría</option>

                <?php foreach ($categorias as $cat): ?>

                    <?php $idCat = (string) $cat['id_categoria']; ?>

                    <option
                        value="<?= e($idCat) ?>"
                        <?= $datosPrevios['categoria_id'] === $idCat ? 'selected' : '' ?>
                    >
                        <?= e((string) $cat['nombre']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <!-- Nivel de prioridad de la incidencia. -->
        <div class="campo">

            <label for="prioridad">Prioridad</label>

            <select id="prioridad" name="prioridad" required>

                <?php foreach ($prioridadesValidas as $prio): ?>

                    <option
                        value="<?= e($prio) ?>"
                        <?= $datosPrevios['prioridad'] === $prio ? 'selected' : '' ?>
                    >
                        <?= e(ucfirst($prio)) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <!-- Descripción detallada del problema. -->
        <div class="campo">

            <label for="descripcion">Descripción</label>

            <textarea
                id="descripcion"
                name="descripcion"
                rows="5"
                maxlength="5000"
                required
            ><?= e($datosPrevios['descripcion']) ?></textarea>

        </div>

        <!-- Botones para guardar o cancelar. -->
        <button type="submit">Guardar incidencia</button>

        <a
            class="boton boton-secundario"
            href="<?= e(ruta('incidencias/listado.php')) ?>"
        >
            Cancelar
        </a>

    </form>

</section>

<?php

// Cargamos el pie común de la página.
require_once __DIR__ . '/../../app/includes/pie.php';