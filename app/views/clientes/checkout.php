<?php include __DIR__ . '/../partials/header_cliente.php'; ?>

<h2 class="titulo-seccion" style="margin-bottom:16px;">Confirmar compra</h2>

<?php if (!empty($error)): ?>
    <div class="alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card" style="margin-bottom:20px;">
    <h3 style="font-size:1rem; margin-bottom:10px;">Resumen</h3>
    <?php foreach ($items as $p): ?>
        <div style="display:flex; justify-content:space-between; padding:6px 0; border-bottom:1px solid var(--border);">
            <span><?= htmlspecialchars($p['Icono']) ?> <?= htmlspecialchars($p['Titulo']) ?></span>
            <span>$<?= number_format((float) $p['PrecioPromo'], 2) ?></span>
        </div>
    <?php endforeach; ?>
    <div style="display:flex; justify-content:space-between; padding-top:10px; font-weight:700;">
        <span>Total</span><span>$<?= number_format($total, 2) ?></span>
    </div>
</div>

<div class="card">
    <?php if (empty($vehiculos)): ?>
        <p style="color:var(--text-muted);">Para comprar necesitas registrar el vehículo al que se le hará el servicio.</p>
        <a href="index.php?ruta=cliente/vehiculos/crear" class="btn btn-primary" style="margin-top:12px;">+ Registrar un vehículo</a>
    <?php else: ?>
    <form method="POST" action="index.php?ruta=cliente/checkout" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group">
            <label class="form-label">¿Para qué vehículo es el servicio?</label>
            <select name="idVehiculo" class="form-control" required>
                <?php foreach ($vehiculos as $v): ?>
                    <option value="<?= (int) $v->getIdVehiculo() ?>"><?= htmlspecialchars($v->getPlaca() . ' — ' . $v->getMarca() . ' ' . $v->getModelo()) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php include __DIR__ . '/../partials/pago_campos.php'; ?>

        <div class="form-acciones">
            <a href="index.php?ruta=cliente/carrito" class="btn btn-secondary">Volver al carrito</a>
            <button type="submit" class="btn btn-primary">Confirmar y pagar · $<?= number_format($total, 2) ?></button>
        </div>
    </form>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../partials/footer_cliente.php'; ?>
