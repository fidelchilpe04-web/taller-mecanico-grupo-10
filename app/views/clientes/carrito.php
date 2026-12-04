<?php include __DIR__ . '/../partials/header_cliente.php'; ?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Mi carrito</h2>
    <a href="index.php?ruta=cliente/catalogo" class="btn btn-secondary">← Seguir viendo promociones</a>
</div>

<div class="card">
    <?php if (empty($items)): ?>
        <p style="color:var(--text-muted);">Tu carrito está vacío.</p>
        <a href="index.php?ruta=cliente/catalogo" class="btn btn-primary" style="margin-top:12px;">Ver catálogo</a>
    <?php else: ?>
    <div class="table-container">
        <table>
            <thead><tr><th>Promoción</th><th style="text-align:right;">Precio</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($items as $p): ?>
                <tr>
                    <td>
                        <div style="font-weight:600;"><?= htmlspecialchars($p['Icono']) ?> <?= htmlspecialchars($p['Titulo']) ?></div>
                        <div style="color:var(--text-muted); font-size:.8rem;">
                            Válida hasta el <?= htmlspecialchars(date('d/m/Y', strtotime($p['FechaFin']))) ?>
                        </div>
                    </td>
                    <td style="text-align:right; color:var(--ok); font-weight:700;">$<?= number_format((float) $p['PrecioPromo'], 2) ?></td>
                    <td style="text-align:right;">
                        <form method="POST" action="index.php?ruta=cliente/carrito/quitar">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int) $p['IdPromocion'] ?>">
                            <button type="submit" class="btn btn-danger" style="padding:6px 12px; font-size:.8rem;">Quitar</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td style="text-align:right; font-weight:700;">Total</td>
                    <td style="text-align:right; font-weight:700; font-size:1.1rem;">$<?= number_format($total, 2) ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <div class="form-acciones" style="margin-top:16px;">
        <a href="index.php?ruta=cliente/checkout" class="btn btn-primary">Continuar con la compra →</a>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../partials/footer_cliente.php'; ?>
