<?php include __DIR__ . '/../partials/header_cliente.php'; ?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Catálogo de promociones</h2>
    <a href="index.php?ruta=cliente/carrito" class="btn btn-secondary">🛒 Ver carrito</a>
</div>

<?php
$rutaBase = 'cliente/catalogo';
$publico = false;
include __DIR__ . '/../partials/promo_tabs.php';
include __DIR__ . '/../partials/promo_grid.php';
?>

<?php include __DIR__ . '/../partials/footer_cliente.php'; ?>
