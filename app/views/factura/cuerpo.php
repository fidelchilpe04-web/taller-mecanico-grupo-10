<?php
/**
 * Cuerpo de la factura (HTML con estilos en línea para que se vea igual en pantalla, al imprimir y en el correo).
 * Espera: $factura, $lineas (PedidoDetalles), $pedido (venta con Estado), $paraCorreo (bool).
 */
$h = fn($v) => htmlspecialchars((string) $v);
$anulada = ($pedido['Estado'] ?? '') === 'Anulado';
?>
<div class="factura-hoja" style="background:#fff; color:#111; font-family:Arial,Helvetica,sans-serif; font-size:14px; max-width:720px; margin:0 auto; padding:28px 32px; border:1px solid #ddd; border-radius:6px;">
    <table role="presentation" width="100%" style="border-collapse:collapse;">
        <tr>
            <td style="vertical-align:top;">
                <div style="font-size:20px; font-weight:800;">⚙ TALLER MECÁNICO</div>
                <div style="color:#555; font-size:12px;">Grupo 10 · Universidad Agraria del Ecuador<br>Documento de práctica académica (no es un comprobante autorizado por el SRI)</div>
            </td>
            <td style="vertical-align:top; text-align:right;">
                <div style="font-size:12px; color:#555;">FACTURA N.º</div>
                <div style="font-size:18px; font-weight:800; letter-spacing:1px; white-space:nowrap;"><?= $h($factura['Numero']) ?></div>
                <div style="font-size:12px; color:#555;">Emitida: <?= $h(date('d/m/Y H:i', strtotime($factura['FechaEmision']))) ?></div>
            </td>
        </tr>
    </table>

    <?php if ($anulada): ?>
        <div style="margin:14px 0; padding:10px 14px; border:2px solid #c62828; color:#c62828; font-weight:800; text-align:center; letter-spacing:2px;">
            FACTURA ANULADA<?= !empty($pedido['MotivoAnulacion']) ? ' — ' . $h($pedido['MotivoAnulacion']) : '' ?>
        </div>
    <?php endif; ?>

    <hr style="border:0; border-top:2px solid #111; margin:16px 0;">

    <table role="presentation" width="100%" style="border-collapse:collapse; font-size:13px;">
        <tr><td style="padding:2px 0; width:110px; color:#555;">Cliente</td><td><strong><?= $h($factura['ClienteNombre']) ?></strong></td></tr>
        <tr><td style="padding:2px 0; color:#555;">Cédula</td><td><?= $h($factura['ClienteCedula'] ?: '—') ?></td></tr>
        <tr><td style="padding:2px 0; color:#555;">Correo</td><td><?= $h($factura['ClienteCorreo']) ?></td></tr>
        <tr><td style="padding:2px 0; color:#555;">Teléfono</td><td><?= $h($factura['ClienteTelefono'] ?: '—') ?></td></tr>
        <tr><td style="padding:2px 0; color:#555;">Pedido</td><td><?= $h($pedido['CodigoReferencia'] ?? '') ?> · <?= $h($pedido['MetodoPago'] ?? '') ?></td></tr>
    </table>

    <table role="presentation" width="100%" style="border-collapse:collapse; margin-top:18px; font-size:13px;">
        <thead>
            <tr style="border-bottom:2px solid #111;">
                <th align="left" style="padding:6px 4px;">Descripción</th>
                <th align="left" style="padding:6px 4px;">Vehículo</th>
                <th align="right" style="padding:6px 4px;">Valor</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($lineas as $l): ?>
            <tr style="border-bottom:1px solid #e3e3e3;">
                <td style="padding:6px 4px;"><?= $h($l['TituloPromo']) ?></td>
                <td style="padding:6px 4px;"><?= $h(trim(($l['Placa'] ?? '') . ' ' . ($l['Marca'] ?? '')) ?: '—') ?></td>
                <td align="right" style="padding:6px 4px;">$<?= number_format((float) $l['PrecioPagado'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <table role="presentation" align="right" style="border-collapse:collapse; margin-top:14px; font-size:13px; min-width:260px;">
        <tr><td style="padding:3px 10px; color:#555;">Subtotal (sin IVA)</td><td align="right" style="padding:3px 0;">$<?= number_format((float) $factura['Subtotal'], 2) ?></td></tr>
        <tr><td style="padding:3px 10px; color:#555;">IVA <?= rtrim(rtrim(number_format((float) $factura['PorcentajeIva'], 2), '0'), '.') ?>%</td><td align="right" style="padding:3px 0;">$<?= number_format((float) $factura['Iva'], 2) ?></td></tr>
        <tr style="border-top:2px solid #111;"><td style="padding:6px 10px; font-weight:800; font-size:15px;">TOTAL</td><td align="right" style="padding:6px 0; font-weight:800; font-size:15px;">$<?= number_format((float) $factura['Total'], 2) ?></td></tr>
    </table>
    <div style="clear:both;"></div>

    <p style="margin-top:26px; font-size:11px; color:#666;">
        Los precios del taller ya incluyen el IVA; este desglose lo separa para tu información.
        Pago simulado: no se realizó ningún cobro real ni se guardaron datos de tarjeta.
    </p>
</div>
