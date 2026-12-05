<?php include __DIR__ . '/../partials/header_publico.php'; ?>

<section class="hero">
    <h1>Cuida tu vehículo con las mejores promociones</h1>
    <p>Paquetes de mantenimiento a precio especial. Elige el que necesitas, crea tu cuenta y reserva tu servicio.</p>
</section>

<main class="publico-contenido">
    <?php
    $rutaBase = 'tienda';
    $publico = true;
    include __DIR__ . '/../partials/promo_tabs.php';
    include __DIR__ . '/../partials/promo_grid.php';
    ?>
</main>

<footer class="publico-pie">⚙️ Taller Mecánico · Guayaquil</footer>
</body>
</html>
