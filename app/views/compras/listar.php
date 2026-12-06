<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $clases = ['Pendiente' => 'est-ingresado', 'Recibida' => 'est-reparado', 'Cancelada' => 'est-vencida']; ?>
<div class="header-seccion">
    <h2 class="titulo-seccion">Compras de repuestos</h2>
    <div style="display:flex; gap:8px;">
        <a href="index.php?ruta=proveedores" class="btn btn-secondary">Proveedores</a>
        <a href="index.php?ruta=compras/crear" class="btn btn-primary">+ Nuevo pedido a proveedor</a>
    </div>
</div>

<nav class="promo-tabs">
    <?php foreach ([''=>'Todas','Pendiente'=>'Pendientes de recibir','Recibida'=>'Recibidas','Cancelada'=>'Canceladas'] as $k=>$t): ?>
        <a href="index.php?ruta=compras<?= $k !== '' ? '&estado=' . $k : '' ?>" class="<?= ($estado ?? '') === $k ? 'active' : '' ?>"><?= $t ?></a>
    <?php endforeach; ?>
</nav>

<div class="card">
    <div class="table-container">
        <table>
            <thead><tr><th>N.º</th><th>Fecha</th><th>Proveedor</th><th>Líneas</th><th>Total</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php if (empty($ordenes)): ?>
                <tr><td colspan="7" style="text-align:center; color:var(--text-muted)">No hay pedidos a proveedores en esta vista.</td></tr>
            <?php else: foreach ($ordenes as $o): ?>
                <tr>
                    <td style="font-weight:700;">#<?= (int) $o['IdOrdenCompra'] ?></td>
                    <td><?= htmlspecialchars(date('d/m/Y', strtotime($o['FechaPedido']))) ?></td>
                    <td><?= htmlspecialchars($o['Proveedor']) ?></td>
                    <td><?= (int) $o['Lineas'] ?></td>
                    <td>$<?= number_format((float) $o['Total'], 2) ?></td>
                    <td><span class="ficha-estado <?= $clases[$o['Estado']] ?? '' ?>"><?= htmlspecialchars($o['Estado']) ?></span></td>
                    <td><a href="index.php?ruta=compras/ver&id=<?= (int) $o['IdOrdenCompra'] ?>" class="btn btn-secondary" style="padding:6px 12px; font-size:.8rem;"><?= $o['Estado'] === 'Pendiente' ? 'Recibir / ver' : 'Ver' ?></a></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
