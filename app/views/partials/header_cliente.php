<?php
// Layout propio y simple para el área de Cliente: a propósito NO reutiliza
// partials/header.php (el sidebar completo del taller), porque ese sidebar
// trae enlaces a Vehículos/Órdenes/Repuestos/Mecánicos/Usuarios que un
// Cliente no puede usar. Aquí solo se muestran las 3 acciones que sí tiene.
use App\Core\Auth;
use App\Core\Csrf;

$r = $_GET['ruta'] ?? 'cliente/panel';
$usuarioActual = Auth::usuario();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(Csrf::token()) ?>">
    <title>Mi cuenta — Taller Mecánico</title>
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" type="image/png" href="img/favicon.png">
</head>
<body style="display:block;">
    <header class="barra">
        <a href="index.php?ruta=cliente/panel" class="barra-logo">⚙️ Taller Mecánico</a>
        <nav class="barra-nav">
            <a href="index.php?ruta=cliente/panel" class="<?= $r === 'cliente/panel' ? 'active' : '' ?>">Mi panel</a>
            <a href="index.php?ruta=cliente/catalogo" class="<?= $r === 'cliente/catalogo' ? 'active' : '' ?>">🏷️ Catálogo</a>
            <a href="index.php?ruta=cliente/vehiculos" class="<?= str_starts_with($r, 'cliente/vehiculos') ? 'active' : '' ?>">Mis vehículos</a>
            <a href="index.php?ruta=cliente/ordenes" class="<?= str_starts_with($r, 'cliente/orden') ? 'active' : '' ?>">Mis solicitudes</a>
        </nav>
        <div class="barra-der"><?php include __DIR__ . '/topbar_cuenta.php'; ?></div>
    </header>
    <div class="cliente-contenido">
    <?php include __DIR__ . '/aviso_correo.php'; ?>
    <?php Auth::mostrarFlash(); ?>
