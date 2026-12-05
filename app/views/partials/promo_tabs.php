<?php
// Pestañas del catálogo. Espera: $filtro, $conteos, $rutaBase ('tienda' | 'cliente/catalogo').
$pestanas = ['todas' => 'Todas las promociones', 'nuevas' => 'Nuevas promociones', 'por-vencer' => 'Próximas a vencer'];
?>
<nav class="promo-tabs" aria-label="Filtrar promociones">
    <?php foreach ($pestanas as $clave => $texto): ?>
        <a href="index.php?ruta=<?= $rutaBase ?>&filtro=<?= $clave ?>" class="<?= $filtro === $clave ? 'active' : '' ?>"
           <?= $filtro === $clave ? 'aria-current="page"' : '' ?>>
            <?= $texto ?> <span class="promo-tab-n"><?= (int) $conteos[$clave] ?></span>
        </a>
    <?php endforeach; ?>
</nav>
