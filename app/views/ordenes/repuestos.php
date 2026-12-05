<?php
use App\Core\Csrf;

include __DIR__ . '/../partials/header.php';
$csrfToken = Csrf::token();
$idOrden = (int) $orden['IdOrden'];
$esPromo = $pago !== null && $pago['Concepto'] === 'promocion';
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Repuestos · Orden #<?= $idOrden ?></h2>
    <a href="index.php?ruta=ordenes" class="btn btn-secondary">← Volver a las órdenes</a>
</div>

<div class="card" style="margin-bottom:20px;">
    <div style="display:flex; gap:28px; flex-wrap:wrap;">
        <div>
            <div class="dato-etiqueta">Vehículo</div>
            <strong><?= htmlspecialchars($orden['Marca'] . ' ' . $orden['Modelo']) ?></strong>
            <span style="color:var(--accent); font-weight:700;"><?= htmlspecialchars($orden['Placa']) ?></span>
        </div>
        <div><div class="dato-etiqueta">Estado del trabajo</div><?= htmlspecialchars($orden['Estado']) ?></div>
        <div><div class="dato-etiqueta">Mecánico</div><?= htmlspecialchars($orden['NombreMecanico'] ?? 'Sin asignar') ?></div>
        <div>
            <div class="dato-etiqueta">Pago</div>
            <?php if ($esPromo): ?>
                Pagada con la promoción
            <?php elseif ($pago): ?>
                Pagada por el cliente (<?= htmlspecialchars($pago['CodigoReferencia']) ?>)
            <?php else: ?>
                Pendiente
            <?php endif; ?>
        </div>
    </div>
    <div style="margin-top:14px; font-size:.9rem;">
        <span class="dato-etiqueta">Falla / trabajo:</span> <?= htmlspecialchars($orden['DescripcionFalla']) ?>
    </div>
</div>

<?php if ($bloqueo): ?>
    <div class="alert-info"><?= htmlspecialchars($bloqueo) ?></div>
<?php endif; ?>
<?php if (!$puedeEditar): ?>
    <div class="alert-info">Vista de solo lectura: los repuestos los registra Recepción o el Admin.</div>
<?php endif; ?>

<div class="card" style="margin-bottom:20px;">
    <h3 style="font-size:1rem; margin-bottom:6px;">Repuestos usados</h3>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Repuesto</th><th style="text-align:right;">Cant.</th>
                    <th style="text-align:right;">Precio</th><th style="text-align:right;">Subtotal</th>
                    <?php if ($puedeEditar && !$bloqueo): ?><th></th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($lineas)): ?>
                    <tr><td colspan="5" style="text-align:center; color:var(--text-muted);">Todavía no se registró ningún repuesto en esta orden.</td></tr>
                <?php else: foreach ($lineas as $l): ?>
                    <tr>
                        <td><?= htmlspecialchars($l['NombreRepuesto']) ?></td>
                        <td style="text-align:right;"><?= (int) $l['Cantidad'] ?></td>
                        <td style="text-align:right;">$<?= number_format((float) $l['PrecioAplicado'], 2) ?></td>
                        <td style="text-align:right;">$<?= number_format((float) $l['Subtotal'], 2) ?></td>
                        <?php if ($puedeEditar && !$bloqueo): ?>
                        <td style="text-align:right;">
                            <form method="POST" action="index.php?ruta=ordenes/repuestos/quitar"
                                  onsubmit="return confirm('¿Quitar este repuesto? Volverá al inventario.');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="idOrden" value="<?= $idOrden ?>">
                                <input type="hidden" name="idDetalle" value="<?= (int) $l['IdDetalle'] ?>">
                                <button type="submit" class="btn btn-danger" style="padding:5px 10px; font-size:.8rem;">Quitar</button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="totales">
        <div><span>Mano de obra</span><span><?= $orden['CostoEstimado'] !== null ? '$' . number_format($manoDeObra, 2) : 'Sin definir' ?></span></div>
        <div><span>Repuestos</span><span>$<?= number_format($totalRepuestos, 2) ?></span></div>
        <?php if ($esPromo): ?>
            <div class="total-final"><span>Total de la orden</span><span>Incluido en la promoción</span></div>
        <?php else: ?>
            <div class="total-final"><span>Total para el cliente</span><span>$<?= number_format($totalGeneral, 2) ?></span></div>
        <?php endif; ?>
    </div>
</div>

<?php if ($puedeEditar && !$bloqueo): ?>
<div class="card">
    <h3 style="font-size:1rem; margin-bottom:12px;">Agregar un repuesto (descuenta del inventario)</h3>
    <form method="POST" action="index.php?ruta=ordenes/repuestos/agregar">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <input type="hidden" name="idOrden" value="<?= $idOrden ?>">

        <div class="form-group">
            <input type="search" id="rep-filtro" class="form-control" placeholder="Buscar repuesto por nombre…" autocomplete="off">
        </div>

        <div class="mec-lista" id="rep-lista">
            <?php foreach ($catalogo as $r):
                $stock = (int) $r['Stock'];
                $clase = $stock <= 0 ? 'ocupado' : ($stock <= 5 ? 'parcial' : 'libre');
            ?>
                <label class="mec-opcion <?= $stock <= 0 ? 'sin-stock' : '' ?>" data-nombre="<?= htmlspecialchars(mb_strtolower($r['NombreRepuesto'])) ?>">
                    <input type="radio" name="idRepuesto" value="<?= (int) $r['IdRepuesto'] ?>" <?= $stock <= 0 ? 'disabled' : '' ?> required>
                    <div class="mec-fila">
                        <span class="mec-punto"></span>
                        <span class="mec-nombre"><?= htmlspecialchars($r['NombreRepuesto']) ?></span>
                        <span class="mec-esp">$<?= number_format((float) $r['PrecioUnitario'], 2) ?> c/u</span>
                        <span class="mec-estado mec-<?= $clase ?>"><?= $stock <= 0 ? 'Agotado' : 'Stock: ' . $stock ?></span>
                    </div>
                </label>
            <?php endforeach; ?>
        </div>
        <?php if (empty($catalogo)): ?>
            <p style="color:var(--text-muted); font-size:.85rem; margin-top:8px;">No hay repuestos en el inventario todavía.</p>
        <?php endif; ?>

        <div class="form-group" style="margin-top:16px; max-width:160px;">
            <label class="form-label">Cantidad</label>
            <input type="number" name="cantidad" class="form-control" min="1" max="1000" value="1" required>
        </div>

        <div class="form-acciones">
            <button type="submit" class="btn btn-primary">Agregar a la orden</button>
        </div>
    </form>
</div>
<script>
(function () {
    var filtro = document.getElementById('rep-filtro');
    if (!filtro) return;
    filtro.addEventListener('input', function () {
        var q = filtro.value.trim().toLowerCase();
        document.querySelectorAll('#rep-lista .mec-opcion').forEach(function (el) {
            el.style.display = (q === '' || el.dataset.nombre.indexOf(q) !== -1) ? '' : 'none';
        });
    });
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/../partials/footer.php'; ?>
