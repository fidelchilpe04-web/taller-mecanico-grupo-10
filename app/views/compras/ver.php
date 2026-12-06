<?php include __DIR__ . '/../partials/header.php'; ?>

<?php
$clases = ['Pendiente' => 'est-ingresado', 'Recibida' => 'est-reparado', 'Cancelada' => 'est-vencida'];
$pendiente = $orden['Estado'] === 'Pendiente';
?>
<div class="header-seccion">
    <h2 class="titulo-seccion">Pedido a proveedor #<?= (int) $orden['IdOrdenCompra'] ?>
        <span class="ficha-estado <?= $clases[$orden['Estado']] ?? '' ?>" style="font-size:.8rem; vertical-align:middle;"><?= htmlspecialchars($orden['Estado']) ?></span></h2>
    <a href="index.php?ruta=compras" class="btn btn-secondary">← Compras</a>
</div>

<div class="card" style="margin-bottom:20px;">
    <p><strong>Proveedor:</strong> <?= htmlspecialchars($orden['Proveedor']) ?>
        <?php if ($orden['TelefonoProveedor']): ?> · Tel. <?= htmlspecialchars($orden['TelefonoProveedor']) ?><?php endif; ?>
        <?php if ($orden['CorreoProveedor']): ?> · <?= htmlspecialchars($orden['CorreoProveedor']) ?><?php endif; ?></p>
    <p style="color:var(--text-muted); font-size:.9rem; margin-top:6px;">
        Pedido el <?= htmlspecialchars(date('d/m/Y', strtotime($orden['FechaPedido']))) ?>
        <?php if ($orden['Creador']): ?>por <?= htmlspecialchars($orden['Creador']) ?><?php endif; ?>
        <?php if ($orden['FechaRecepcion']): ?> · Recibido el <?= htmlspecialchars(date('d/m/Y H:i', strtotime($orden['FechaRecepcion']))) ?><?php if ($orden['Receptor']): ?> por <?= htmlspecialchars($orden['Receptor']) ?><?php endif; ?><?php endif; ?>
    </p>
    <?php if ($orden['Observaciones']): ?><p style="margin-top:6px;"><?= htmlspecialchars($orden['Observaciones']) ?></p><?php endif; ?>
</div>

<form method="POST" action="index.php?ruta=compras/recibir">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="id" value="<?= (int) $orden['IdOrdenCompra'] ?>">
    <div class="card">
        <div class="table-container">
            <table>
                <thead><tr><th>Repuesto</th><th>Pedido</th><th>Costo c/u</th><th>Subtotal</th><th><?= $pendiente ? 'Llegó' : 'Recibido' ?></th></tr></thead>
                <tbody>
                <?php foreach ($orden['Detalles'] as $d): ?>
                    <tr>
                        <td style="font-weight:600;"><?= htmlspecialchars($d['NombreRepuesto']) ?></td>
                        <td><?= (int) $d['CantidadPedida'] ?></td>
                        <td>$<?= number_format((float) $d['CostoUnitario'], 2) ?></td>
                        <td>$<?= number_format((float) $d['Subtotal'], 2) ?></td>
                        <td>
                            <?php if ($pendiente): ?>
                                <input type="number" name="recibido[<?= (int) $d['IdDetalle'] ?>]" class="form-control" style="width:90px;"
                                       min="0" max="<?= (int) $d['CantidadPedida'] ?>" value="<?= (int) $d['CantidadPedida'] ?>">
                            <?php else: ?>
                                <?= (int) $d['CantidadRecibida'] ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="resumen-total"><span>Total del pedido</span><span class="precio">$<?= number_format((float) $orden['Total'], 2) ?></span></div>
    </div>

    <?php if ($pendiente): ?>
    <p style="color:var(--text-muted); font-size:.85rem; margin:12px 0;">
        Cuando llegue la mercadería, revisa cuántas unidades llegaron de cada repuesto (por defecto, todo lo pedido) y pulsa
        «Registrar recepción»: el stock sube automáticamente.
    </p>
    <div class="form-acciones" style="justify-content:space-between;">
        <button type="submit" form="form-cancelar" class="btn btn-danger" onclick="return confirm('¿Cancelar este pedido a proveedor?')">Cancelar pedido</button>
        <button type="submit" class="btn btn-primary">✔ Registrar recepción</button>
    </div>
    <?php endif; ?>
</form>
<?php if ($pendiente): ?>
<form id="form-cancelar" method="POST" action="index.php?ruta=compras/cancelar">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="id" value="<?= (int) $orden['IdOrdenCompra'] ?>">
</form>
<?php endif; ?>

<?php include __DIR__ . '/../partials/footer.php'; ?>
