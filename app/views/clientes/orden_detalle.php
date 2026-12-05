<?php include __DIR__ . '/../partials/header_cliente.php';
$idOrden = (int) $orden['IdOrden'];
$esPromo = $pago !== null && $pago['Concepto'] === 'promocion';
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Solicitud #<?= $idOrden ?></h2>
    <a href="index.php?ruta=cliente/ordenes" class="btn btn-secondary">← Mis solicitudes</a>
</div>

<div class="card" style="margin-bottom:20px;">
    <div style="display:flex; gap:28px; flex-wrap:wrap;">
        <div><div class="dato-etiqueta">Vehículo</div><?= htmlspecialchars($orden['Placa'] . ' — ' . $orden['Marca'] . ' ' . $orden['Modelo']) ?></div>
        <div><div class="dato-etiqueta">Fecha</div><?= htmlspecialchars($orden['FechaIngreso']) ?></div>
        <div><div class="dato-etiqueta">Mecánico</div><?= htmlspecialchars($orden['NombreMecanico'] ?? 'Sin asignar') ?></div>
        <div><div class="dato-etiqueta">Estado</div><?= htmlspecialchars($orden['Estado']) ?></div>
    </div>
    <div style="margin-top:14px; font-size:.9rem;"><span class="dato-etiqueta">Motivo:</span> <?= htmlspecialchars($orden['DescripcionFalla']) ?></div>
</div>

<div class="card" style="margin-bottom:20px;">
    <h3 style="font-size:1rem; margin-bottom:6px;">Detalle de costos</h3>
    <?php if (!empty($lineas)): ?>
    <div class="table-container">
        <table>
            <thead><tr><th>Repuesto</th><th style="text-align:right;">Cant.</th><th style="text-align:right;">Precio</th><th style="text-align:right;">Subtotal</th></tr></thead>
            <tbody>
                <?php foreach ($lineas as $l): ?>
                <tr>
                    <td><?= htmlspecialchars($l['NombreRepuesto']) ?></td>
                    <td style="text-align:right;"><?= (int) $l['Cantidad'] ?></td>
                    <td style="text-align:right;">$<?= number_format((float) $l['PrecioAplicado'], 2) ?></td>
                    <td style="text-align:right;"><?= $esPromo ? 'Incluido' : '$' . number_format((float) $l['Subtotal'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <p style="color:var(--text-muted); font-size:.9rem;">Todavía no se han registrado repuestos en esta solicitud.</p>
    <?php endif; ?>

    <div class="totales">
        <div><span>Mano de obra</span><span><?= $manoDeObra !== null ? '$' . number_format($manoDeObra, 2) : 'Por cotizar' ?></span></div>
        <div><span>Repuestos</span><span><?= $esPromo ? 'Incluidos' : '$' . number_format($totalRepuestos, 2) ?></span></div>
        <div class="total-final">
            <span>Total</span>
            <span><?= $esPromo ? '$' . number_format((float) ($manoDeObra ?? 0), 2) . ' (promoción)' : '$' . number_format($total, 2) ?></span>
        </div>
    </div>
</div>

<div class="card">
    <?php if ($esPromo): ?>
        <p>✅ Esta solicitud ya está pagada con tu promoción
           (<a href="index.php?ruta=cliente/pedido&id=<?= (int) $pago['IdPedido'] ?>"><?= htmlspecialchars($pago['CodigoReferencia']) ?></a>).</p>
    <?php elseif ($pago): ?>
        <p>✅ Pagada (simulado) el <?= htmlspecialchars(date('d/m/Y H:i', strtotime($pago['FechaPedido']))) ?> con
           <?= htmlspecialchars($pago['MetodoPago']) ?> —
           <a href="index.php?ruta=cliente/pedido&id=<?= (int) $pago['IdPedido'] ?>">ver comprobante <?= htmlspecialchars($pago['CodigoReferencia']) ?></a>.</p>
    <?php elseif ($puedePagar && $total > 0): ?>
        <div class="alert-info">Compra simulada: no se realiza ningún cobro ni se pide ningún dato de tarjeta.</div>
        <form method="POST" action="index.php?ruta=cliente/orden/pagar">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="idOrden" value="<?= $idOrden ?>">
            <div class="form-group">
                <label class="form-label">Método de pago</label>
                <?php foreach ($metodos as $i => $m): ?>
                    <label style="display:flex; align-items:center; gap:8px; padding:6px 0; cursor:pointer;">
                        <input type="radio" name="metodo" value="<?= htmlspecialchars($m) ?>" <?= $i === 0 ? 'checked' : '' ?> required>
                        <?= htmlspecialchars($m) ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="form-acciones">
                <button type="submit" class="btn btn-primary">Pagar · $<?= number_format($total, 2) ?></button>
            </div>
        </form>
    <?php elseif ($puedePagar): ?>
        <p style="color:var(--text-muted);">El taller aún no definió el costo de esta solicitud. Podrás pagarla cuando lo cotice.</p>
    <?php else: ?>
        <p style="color:var(--text-muted);">
            Podrás pagar cuando el taller marque tu vehículo como <strong>Reparado</strong>. Hasta entonces el total puede
            cambiar si se agregan repuestos.
        </p>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../partials/footer_cliente.php'; ?>
