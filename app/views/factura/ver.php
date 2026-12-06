<?php
// Factura imprimible. La ve el cliente dueño (layout de cliente) o el personal (layout del taller).
$layout = $esCliente ? 'header_cliente' : 'header';
$footer = $esCliente ? 'footer_cliente' : 'footer';
include __DIR__ . '/../partials/' . $layout . '.php';
$volver = $esCliente ? 'index.php?ruta=cliente/pedido&id=' . (int) $pedido['IdPedido'] : 'index.php?ruta=ventas/ver&id=' . (int) $pedido['IdPedido'];
?>

<div class="header-seccion no-imprimir">
    <h2 class="titulo-seccion">Factura <?= htmlspecialchars($factura['Numero']) ?></h2>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
        <a href="<?= htmlspecialchars($volver) ?>" class="btn btn-secondary">← Volver</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">🖨️ Imprimir</button>
        <form method="POST" action="index.php?ruta=factura/enviar">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= (int) $pedido['IdPedido'] ?>">
            <button type="submit" class="btn btn-secondary">✉️ Enviar a mi correo</button>
        </form>
    </div>
</div>
<?php if (!empty($factura['EnviadaEn'])): ?>
    <p class="no-imprimir" style="color:var(--text-muted); font-size:.85rem; margin:-8px 0 14px;">Última vez enviada al correo: <?= htmlspecialchars(date('d/m/Y H:i', strtotime($factura['EnviadaEn']))) ?></p>
<?php endif; ?>

<div id="zona-factura">
    <?php $paraCorreo = false; include __DIR__ . '/cuerpo.php'; ?>
</div>

<?php include __DIR__ . '/../partials/' . $footer . '.php'; ?>
