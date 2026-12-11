<?php

declare(strict_types=1);

require_once __DIR__ . '/funciones.php';

$tituloPagina = isset($tituloPagina) && is_string($tituloPagina) && $tituloPagina !== ''
    ? $tituloPagina
    : 'Portal de Incidencias';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($tituloPagina) ?> — Portal de Incidencias</title>
    <link rel="stylesheet" href="<?= e(ruta('css/estilos.css')) ?>">
</head>
<body>
    <header class="cabecera-sitio">
        <div class="contenedor-cabecera">
            <p class="marca-sitio"><a href="<?= e(ruta('index.php')) ?>">Portal de Incidencias</a></p>
            <?php require __DIR__ . '/menu.php'; ?>
        </div>
    </header>
    <main class="contenedor-principal">