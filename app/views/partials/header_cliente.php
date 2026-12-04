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
    <style>
        .cliente-topnav {
            display:flex; align-items:center; gap:18px; flex-wrap:wrap;
            padding:16px 24px; border-bottom:1px solid var(--border);
        }
        .cliente-topnav .logo { font-weight:700; margin-right:auto; }
        .cliente-topnav a { color: var(--text-muted); }
        .cliente-topnav a.active { color: var(--accent, #3ecf8e); font-weight:600; }
        .cliente-contenido { max-width: 960px; margin: 24px auto; padding: 0 20px; }
    </style>
</head>
<body style="display:block;">
    <div class="cliente-topnav">
        <span class="logo">⚙️ Taller Mecánico</span>
        <a href="index.php?ruta=cliente/panel" class="<?= $r === 'cliente/panel' ? 'active' : '' ?>">Mi panel</a>
        <a href="index.php?ruta=cliente/catalogo" class="<?= $r === 'cliente/catalogo' ? 'active' : '' ?>">🏷️ Catálogo</a>
        <a href="index.php?ruta=cliente/carrito" class="<?= str_starts_with($r, 'cliente/carrito') || $r === 'cliente/checkout' ? 'active' : '' ?>">🛒 Carrito<?php $nCarrito = count($_SESSION['carrito'] ?? []); echo $nCarrito > 0 ? ' (' . $nCarrito . ')' : ''; ?></a>
        <a href="index.php?ruta=cliente/vehiculos" class="<?= str_starts_with($r, 'cliente/vehiculos') ? 'active' : '' ?>">Mis vehículos</a>
        <a href="index.php?ruta=cliente/ordenes" class="<?= str_starts_with($r, 'cliente/ordenes') ? 'active' : '' ?>">Mis solicitudes</a>
        <a href="index.php?ruta=cliente/pedidos" class="<?= str_starts_with($r, 'cliente/pedido') ? 'active' : '' ?>">Mis compras</a>
        <span style="color:var(--text-muted); font-size:.85rem;">
            <?= htmlspecialchars($usuarioActual['nombre'] ?? '') ?>
        </span>
        <a href="index.php?ruta=auth/cambiar-password" class="<?= $r === 'auth/cambiar-password' ? 'active' : '' ?>">Cambiar contraseña</a>
        <a href="index.php?ruta=auth/logout" class="btn btn-secondary" style="padding:6px 12px;">Cerrar sesión</a>
    </div>
    <div class="cliente-contenido">
    <?php Auth::mostrarFlash(); ?>
