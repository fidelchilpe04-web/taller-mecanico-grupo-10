<?php
include __DIR__ . '/../partials/header.php';
$estado = $venta['Estado'];
$puedeCobrar = $estado === 'Pendiente de pago';
$puedeAnular = in_array($estado, ['Pagado (simulado)', 'Pendiente de pago'], true);
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Venta <?= htmlspecialchars($venta['CodigoReferencia']) ?></h2>
    <a href="index.php?ruta=ventas" class="btn btn-secondary">← Ventas</a>
</div>

<div class="card" style="margin-bottom:20px;">
    <div style="display:flex; gap:28px; flex-wrap:wrap;">
        <div><div class="dato-etq">Cliente</div><?= htmlspecialchars(trim($venta['Nombre'] . ' ' . ($venta['Apellido'] ?? ''))) ?></div>
        <div><div class="dato-etq">Cédula</div><?= htmlspecialchars($venta['Cedula'] ?? '—') ?></div>
        <div><div class="dato-etq">Correo</div><?= htmlspecialchars($venta['Correo']) ?></div>
        <div><div class="dato-etq">Fecha del pedido</div><?= htmlspecialchars(date('d/m/Y H:i', strtotime($venta['FechaPedido']))) ?></div>
        <div><div class="dato-etq">Método</div><?= htmlspecialchars($venta['MetodoPago']) ?></div>
        <?php if (!empty($venta['Comprobante'])): ?><div><div class="dato-etq">Comprobante</div><?= htmlspecialchars($venta['Comprobante']) ?></div><?php endif; ?>
        <div><div class="dato-etq">Estado</div><strong><?= htmlspecialchars($estado) ?></strong></div>
        <?php if (!empty($venta['FechaPago'])): ?><div><div class="dato-etq">Pagado el</div><?= htmlspecialchars(date('d/m/Y H:i', strtotime($venta['FechaPago']))) ?></div><?php endif; ?>
        <div><div class="dato-etq">Total</div><strong>$<?= number_format((float) $venta['Total'], 2) ?></strong></div>
    </div>

    <?php if ($estado === 'Anulado'): ?>
        <div class="alert-error" style="margin-top:16px;">
            Venta anulada el <?= htmlspecialchars(date('d/m/Y H:i', strtotime($venta['FechaAnulacion']))) ?>
            por <?= htmlspecialchars($venta['NombreAnula'] ?? '—') ?>. Motivo: <?= htmlspecialchars($venta['MotivoAnulacion'] ?? '') ?>
        </div>
    <?php endif; ?>

    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:16px;">
        <?php if ($factura): ?>
            <a href="index.php?ruta=factura&id=<?= (int) $venta['IdPedido'] ?>" class="btn btn-primary">🧾 Factura <?= htmlspecialchars($factura['Numero']) ?></a>
        <?php endif; ?>
        <?php if ($puedeCobrar): ?>
            <form method="POST" action="index.php?ruta=ventas/cobrar" onsubmit="return confirm('¿Confirmas que el cliente pagó $<?= number_format((float) $venta['Total'], 2) ?> en el taller?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int) $venta['IdPedido'] ?>">
                <button type="submit" class="btn btn-primary">💵 Registrar pago recibido</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="card" style="margin-bottom:20px;">
    <div class="table-container">
        <table>
            <thead><tr><th>Detalle</th><th>Vehículo</th><th>Estado del servicio</th><th style="text-align:right;">Precio</th></tr></thead>
            <tbody>
            <?php foreach ($detalles as $d): ?>
                <tr>
                    <td><?= htmlspecialchars($d['TituloPromo']) ?></td>
                    <td><?= htmlspecialchars(trim(($d['Placa'] ?? '') . ' ' . ($d['Marca'] ?? '') . ' ' . ($d['Modelo'] ?? '')) ?: '—') ?></td>
                    <td><?= htmlspecialchars($d['EstadoOrden'] ?? '—') ?></td>
                    <td style="text-align:right;">$<?= number_format((float) $d['PrecioPagado'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($puedeAnular): ?>
<div class="card">
    <h3 style="margin-bottom:10px;">Anular esta venta</h3>
    <p style="color:var(--text-muted); font-size:.85rem; margin-bottom:12px;">
        Se devuelven los cupos de las promociones y se retiran las órdenes que el taller aún no empezó.
        Si el cliente ya pagó, la devolución del dinero se hace aparte, en el mostrador. Queda registrado quién anuló y por qué.
    </p>
    <form method="POST" action="index.php?ruta=ventas/anular" onsubmit="return confirm('¿Anular esta venta? No se puede deshacer.');" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <input type="hidden" name="id" value="<?= (int) $venta['IdPedido'] ?>">
        <div class="form-group" style="flex:1; min-width:240px; margin:0;">
            <label class="form-label">Motivo (obligatorio)</label>
            <input type="text" name="motivo" class="form-control" minlength="5" maxlength="255" required placeholder="Ej.: el cliente pidió cancelar la compra">
        </div>
        <button type="submit" class="btn btn-danger">Anular venta</button>
    </form>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../partials/footer.php'; ?>
