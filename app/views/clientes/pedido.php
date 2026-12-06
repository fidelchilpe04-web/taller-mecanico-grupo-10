<?php include __DIR__ . '/../partials/header_cliente.php';

$pendiente = $pedido['Estado'] === 'Pendiente de pago';
$cancelado = $pedido['Estado'] === 'Cancelado';
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Compra <?= htmlspecialchars($pedido['CodigoReferencia']) ?></h2>
    <a href="index.php?ruta=cliente/pedidos" class="btn btn-secondary">← Mis compras</a>
</div>

<div class="card" style="margin-bottom:20px;">
    <div style="display:flex; gap:28px; flex-wrap:wrap;">
        <div><div style="color:var(--text-muted); font-size:.8rem;">Fecha</div><?= htmlspecialchars(date('d/m/Y H:i', strtotime($pedido['FechaPedido']))) ?></div>
        <div><div style="color:var(--text-muted); font-size:.8rem;">Método</div><?= htmlspecialchars($pedido['MetodoPago']) ?></div>
        <div><div style="color:var(--text-muted); font-size:.8rem;">Estado</div><?= htmlspecialchars($pedido['Estado']) ?></div>
        <?php if (!empty($pedido['Comprobante'])): ?>
            <div><div style="color:var(--text-muted); font-size:.8rem;">N.º de comprobante</div><?= htmlspecialchars($pedido['Comprobante']) ?></div>
        <?php endif; ?>
        <div><div style="color:var(--text-muted); font-size:.8rem;">Total</div><strong>$<?= number_format((float) $pedido['Total'], 2) ?></strong></div>
    </div>
    <?php if ($pedido['Estado'] === 'Pagado (simulado)'): ?>
        <div style="margin-top:14px;"><a href="index.php?ruta=factura&id=<?= (int) $pedido['IdPedido'] ?>" class="btn btn-primary">🧾 Ver / imprimir factura</a></div>
    <?php endif; ?>
    <?php if ($pendiente): ?>
        <div class="alert-warn" style="margin:16px 0 0;">
            <strong>Falta pagar.</strong> Imprime tu orden de pago y llévala al taller. Mientras no pagues, puedes cancelar el pedido.
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:14px;">
            <button type="button" class="btn btn-primary" id="abrir-ticket">🖨️ Ver e imprimir mi orden de pago</button>
            <form method="POST" action="index.php?ruta=cliente/pedido/cancelar" onsubmit="return confirm('¿Cancelar este pedido? Se retirarán las solicitudes de servicio que generó.');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int) $pedido['IdPedido'] ?>">
                <button type="submit" class="btn btn-danger">Cancelar pedido</button>
            </form>
        </div>
    <?php elseif ($cancelado): ?>
        <div class="alert-info" style="margin:16px 0 0;">Este pedido fue cancelado y no se realizó ningún cobro.</div>
    <?php else: ?>
        <p style="color:var(--text-muted); font-size:.85rem; margin-top:14px;">
            Simulación: no se realizó ningún cobro real. El taller ya recibió tu solicitud de servicio.
        </p>
    <?php endif; ?>
</div>

<div class="card">
    <div class="table-container">
        <table>
            <thead><tr><th>Promoción</th><th>Vehículo</th><th>Estado del servicio</th><th style="text-align:right;">Precio</th></tr></thead>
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
    <?php if (!$cancelado): ?>
    <div class="form-acciones" style="margin-top:16px;">
        <a href="index.php?ruta=cliente/ordenes" class="btn btn-primary">Ver mis solicitudes de servicio</a>
    </div>
    <?php endif; ?>
</div>

<?php if ($pendiente): ?>
<!-- Ventana con la ORDEN DE PAGO para imprimir y llevar al taller -->
<div class="ticket-fondo" id="ticket-fondo" hidden>
    <div class="ticket-ventana" role="dialog" aria-modal="true" aria-label="Orden de pago">
        <div class="ticket" id="ticket">
            <div class="ticket-cab">
                <div class="ticket-logo">⚙ TALLER MECÁNICO</div>
                <div>ORDEN DE PAGO — PAGO EN EL TALLER</div>
            </div>
            <div class="ticket-ref"><?= htmlspecialchars($pedido['CodigoReferencia']) ?></div>
            <table class="ticket-tabla">
                <tr><th>Fecha</th><td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($pedido['FechaPedido']))) ?></td></tr>
                <tr><th>Cliente</th><td><?= htmlspecialchars(\App\Core\Auth::usuario()['nombre'] ?? '') ?></td></tr>
                <tr><th>Correo</th><td><?= htmlspecialchars(\App\Core\Auth::usuario()['correo'] ?? '') ?></td></tr>
                <?php if (!empty($cliente['Telefono'])): ?><tr><th>Teléfono</th><td><?= htmlspecialchars($cliente['Telefono']) ?></td></tr><?php endif; ?>
            </table>
            <table class="ticket-tabla ticket-items">
                <thead><tr><th>Servicio</th><th>Vehículo</th><th style="text-align:right;">Precio</th></tr></thead>
                <tbody>
                <?php foreach ($detalles as $d): ?>
                    <tr>
                        <td><?= htmlspecialchars($d['TituloPromo']) ?></td>
                        <td><?= $d['Placa'] ? htmlspecialchars($d['Placa']) : '—' ?></td>
                        <td style="text-align:right;">$<?= number_format((float) $d['PrecioPagado'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="ticket-total"><span>TOTAL A PAGAR</span><span>$<?= number_format((float) $pedido['Total'], 2) ?></span></div>
            <p class="ticket-nota">
                Presenta esta orden en el taller para realizar el pago y retirar tu servicio.
                Estado: <strong>PENDIENTE DE PAGO</strong>.<br>
                <em>Documento de práctica académica (pago simulado): no es una factura.</em>
            </p>
        </div>
        <div class="ticket-botones">
            <button type="button" class="btn btn-primary" id="imprimir-ticket">🖨️ Imprimir</button>
            <button type="button" class="btn btn-secondary" id="cerrar-ticket">Cerrar</button>
        </div>
    </div>
</div>
<script>
(function () {
    var fondo = document.getElementById('ticket-fondo');
    function abrir() { fondo.hidden = false; document.body.classList.add('con-ticket'); }
    function cerrar() { fondo.hidden = true; document.body.classList.remove('con-ticket'); }
    document.getElementById('abrir-ticket').addEventListener('click', abrir);
    document.getElementById('cerrar-ticket').addEventListener('click', cerrar);
    document.getElementById('imprimir-ticket').addEventListener('click', function () { window.print(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') cerrar(); });
    <?php if (!empty($imprimir)): ?>abrir();<?php endif; ?>
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/../partials/footer_cliente.php'; ?>
