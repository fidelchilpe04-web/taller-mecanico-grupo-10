<?php include __DIR__ . '/../partials/header_cliente.php'; ?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Compra <?= htmlspecialchars($pedido['CodigoReferencia']) ?></h2>
    <a href="index.php?ruta=cliente/pedidos" class="btn btn-secondary">← Mis compras</a>
</div>

<div class="card" style="margin-bottom:20px;">
    <div style="display:flex; gap:28px; flex-wrap:wrap;">
        <div><div style="color:var(--text-muted); font-size:.8rem;">Fecha</div><?= htmlspecialchars(date('d/m/Y H:i', strtotime($pedido['FechaPedido']))) ?></div>
        <div><div style="color:var(--text-muted); font-size:.8rem;">Método</div><?= htmlspecialchars($pedido['MetodoPago']) ?></div>
        <div><div style="color:var(--text-muted); font-size:.8rem;">Estado</div><?= htmlspecialchars($pedido['Estado']) ?></div>
        <div><div style="color:var(--text-muted); font-size:.8rem;">Total</div><strong>$<?= number_format((float) $pedido['Total'], 2) ?></strong></div>
    </div>
    <p style="color:var(--text-muted); font-size:.85rem; margin-top:14px;">
        Simulación: no se realizó ningún cobro real. El taller ya recibió tu solicitud de servicio.
    </p>
</div>

<div class="card">
    <div class="table-container">
        <table>
            <thead><tr><th>Promoción</th><th>Vehículo</th><th>Estado del servicio</th><th style="text-align:right;">Pagado</th></tr></thead>
            <tbody>
                <?php foreach ($detalles as $d): ?>
                <tr>
                    <td><?= htmlspecialchars($d['TituloPromo']) ?></td>
                    <td><?= $d['Placa'] ? htmlspecialchars($d['Placa'] . ' — ' . $d['Marca'] . ' ' . $d['Modelo']) : '—' ?></td>
                    <td><?= htmlspecialchars($d['EstadoOrden'] ?? '—') ?></td>
                    <td style="text-align:right;">$<?= number_format((float) $d['PrecioPagado'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="form-acciones" style="margin-top:16px;">
        <a href="index.php?ruta=cliente/ordenes" class="btn btn-primary">Ver mis solicitudes de servicio</a>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer_cliente.php'; ?>
