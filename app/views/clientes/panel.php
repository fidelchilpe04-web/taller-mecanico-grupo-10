<?php include __DIR__ . '/../partials/header_cliente.php'; ?>

<h2 class="titulo-seccion" style="margin-bottom:6px;">
    ¡Bienvenido, <?= htmlspecialchars($usuario['nombre']) ?>!
</h2>
<p style="color:var(--text-muted); margin-bottom:20px;">
    Desde aquí puedes registrar tus vehículos y pedir que el taller revise alguno.
</p>

<div class="card" style="display:flex; gap:24px; flex-wrap:wrap; margin-bottom:20px;">
    <div>
        <div style="font-size:2rem; font-weight:700;"><?= (int) $totalVehiculos ?></div>
        <div style="color:var(--text-muted); font-size:.9rem;">Vehículo(s) registrado(s)</div>
    </div>
    <div>
        <div style="font-size:2rem; font-weight:700;"><?= (int) $totalOrdenes ?></div>
        <div style="color:var(--text-muted); font-size:.9rem;">Solicitud(es) de servicio</div>
    </div>
</div>

<div class="card" style="display:flex; gap:12px; flex-wrap:wrap;">
    <a href="index.php?ruta=cliente/catalogo" class="btn btn-primary">🏷️ Ver promociones</a>
    <a href="index.php?ruta=cliente/vehiculos/crear" class="btn btn-secondary">+ Registrar un vehículo</a>
    <a href="index.php?ruta=cliente/ordenes/crear" class="btn btn-secondary">Solicitar un servicio</a>
</div>

<div class="card" style="margin-top:20px;">
    <h3 style="margin-bottom:12px; font-size:1rem;">Mis datos</h3>
    <div style="font-size:.9rem; color:var(--text-muted);">
        <div><?= htmlspecialchars($usuario['correo']) ?></div>
        <?php if ($cliente): ?>
            <?php if (!empty($cliente['Telefono'])): ?><div><?= htmlspecialchars($cliente['Telefono']) ?></div><?php endif; ?>
            <?php if (!empty($cliente['Ciudad'])): ?><div><?= htmlspecialchars($cliente['Ciudad']) ?></div><?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer_cliente.php'; ?>
