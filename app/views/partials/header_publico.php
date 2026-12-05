<?php
// Cabecera de la página de inicio pública (visitantes sin sesión): solo catálogo + entrar / crear cuenta.
use App\Core\Auth;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Promociones — Taller Mecánico</title>
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" type="image/png" href="img/favicon.png">
</head>
<body style="display:block;">
    <header class="barra">
        <a href="index.php?ruta=tienda" class="barra-logo">⚙️ Taller Mecánico</a>
        <div class="barra-der">
            <a href="index.php?ruta=auth/login&siguiente=cliente/catalogo" class="barra-icono" title="Carrito: inicia sesión para comprar" aria-label="Carrito">🛒</a>
            <a href="index.php?ruta=auth/login" class="btn btn-secondary" style="padding:8px 14px;">Iniciar sesión</a>
            <a href="index.php?ruta=auth/registrar-cliente" class="btn btn-primary" style="padding:8px 14px;">Crear cuenta</a>
        </div>
    </header>
    <div class="publico-flash"><?php Auth::mostrarFlash(); ?></div>
