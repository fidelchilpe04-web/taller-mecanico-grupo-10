<?php
// Tarjetas de promociones. Espera: $promociones, $filtro, $publico (bool), y si NO es público: $enCarrito, $csrfToken.
$vacio = [
    'todas'      => 'Por ahora no hay promociones vigentes. ¡Vuelve pronto!',
    'nuevas'     => 'No hay promociones nuevas en este momento. Mira «Todas las promociones».',
    'por-vencer' => 'Ninguna promoción vence en los próximos días.',
][$filtro] ?? 'No hay promociones.';
?>
<?php if (empty($promociones)): ?>
    <div class="card"><p style="color:var(--text-muted);"><?= htmlspecialchars($vacio) ?></p></div>
<?php else: ?>
<div class="promo-grid">
    <?php foreach ($promociones as $p): ?>
        <?php
        $regular = (float) $p['PrecioRegular'];
        $promo   = (float) $p['PrecioPromo'];
        $dto     = $regular > 0 ? (int) round((1 - $promo / $regular) * 100) : 0;
        $incluye = array_filter(array_map('trim', preg_split('/\R/', (string) $p['Incluye'])));
        $cupos   = $p['Cupos'] === null ? null : (int) $p['Cupos'];
        $dias    = (int) $p['_dias'];
        $vence   = $dias <= 0 ? 'Vence hoy' : ($dias === 1 ? 'Vence mañana' : 'Vence en ' . $dias . ' días');
        ?>
        <div class="promo-card">
            <?php if ($dto > 0): ?><span class="promo-dto">−<?= $dto ?>%</span><?php endif; ?>
            <div class="promo-etiquetas">
                <?php if (!empty($p['_nueva'])): ?><span class="etq etq-nueva">Nueva</span><?php endif; ?>
                <?php if ($dias <= 7): ?><span class="etq etq-vence"><?= $vence ?></span><?php endif; ?>
            </div>
            <div class="promo-icono"><?= htmlspecialchars($p['Icono']) ?></div>
            <?php if (!empty($p['Categoria'])): ?><div class="promo-cat"><?= htmlspecialchars($p['Categoria']) ?></div><?php endif; ?>
            <h3><?= htmlspecialchars($p['Titulo']) ?></h3>
            <?php if (!empty($p['Descripcion'])): ?>
                <p class="promo-desc"><?= nl2br(htmlspecialchars($p['Descripcion'])) ?></p>
            <?php endif; ?>
            <?php if ($incluye): ?>
                <ul class="promo-incluye">
                    <?php foreach ($incluye as $linea): ?><li><?= htmlspecialchars($linea) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <div class="promo-precio">
                <span class="precio-promo">$<?= number_format($promo, 2) ?></span>
                <?php if ($regular > $promo): ?><span class="precio-regular">$<?= number_format($regular, 2) ?></span><?php endif; ?>
            </div>
            <div class="promo-meta">
                Válida hasta el <?= htmlspecialchars(date('d/m/Y', strtotime($p['FechaFin']))) ?>
                <?php if ($cupos !== null): ?> · Quedan <?= $cupos ?> cupo(s)<?php endif; ?>
            </div>
            <?php if ($publico): ?>
                <a href="index.php?ruta=auth/login&siguiente=cliente/catalogo&agregar=<?= (int) $p['IdPromocion'] ?>"
                   class="btn btn-primary" style="width:100%; text-align:center;">Comprar</a>
            <?php elseif (in_array((int) $p['IdPromocion'], $enCarrito, true)): ?>
                <a href="index.php?ruta=cliente/carrito" class="btn btn-secondary" style="width:100%; text-align:center;">✔ En tu carrito</a>
            <?php else: ?>
                <form method="POST" action="index.php?ruta=cliente/carrito/agregar">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int) $p['IdPromocion'] ?>">
                    <input type="hidden" name="filtro" value="<?= htmlspecialchars($filtro) ?>">
                    <button type="submit" class="btn btn-primary" style="width:100%;">Agregar al carrito</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
