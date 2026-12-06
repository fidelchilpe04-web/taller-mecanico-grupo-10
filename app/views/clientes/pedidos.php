<?php include __DIR__ . '/../partials/header_cliente.php'; ?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Mis compras</h2>
    <a href="index.php?ruta=cliente/catalogo" class="btn btn-primary">Ver catálogo</a>
</div>

<div class="card">
    <?php if (empty($pedidos)): ?>
        <p style="color:var(--text-muted);">Todavía no has comprado ninguna promoción.</p>
    <?php else: ?>
    <div class="table-container">
        <table>
            <thead><tr><th>Referencia</th><th>Fecha</th><th>Ítems</th><th>Método</th><th>Estado</th><th style="text-align:right;">Total</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($pedidos as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['CodigoReferencia']) ?></td>
                    <td><?= htmlspecialchars(date('d/m/Y', strtotime($p['FechaPedido']))) ?></td>
                    <td><?= (int) $p['Items'] ?></td>
                    <td><?= htmlspecialchars($p['MetodoPago']) ?></td>
                    <td><span class="ficha-estado <?= in_array($p['Estado'], ['Cancelado', 'Anulado'], true) ? 'est-vencida' : ($p['Estado'] === 'Pendiente de pago' ? 'est-ingresado' : 'est-reparado') ?>"><?= htmlspecialchars($p['Estado']) ?></span></td>
                    <td style="text-align:right;">$<?= number_format((float) $p['Total'], 2) ?></td>
                    <td><a href="index.php?ruta=cliente/pedido&id=<?= (int) $p['IdPedido'] ?>" class="btn btn-secondary" style="padding:6px 12px; font-size:.8rem;">Ver</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../partials/footer_cliente.php'; ?>
