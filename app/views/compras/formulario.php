<?php include __DIR__ . '/../partials/header.php'; ?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Nuevo pedido a proveedor</h2>
    <a href="index.php?ruta=compras" class="btn btn-secondary">← Compras</a>
</div>

<?php if (empty($proveedores)): ?>
    <div class="card"><p style="color:var(--text-muted); margin-bottom:12px;">Primero registra al proveedor al que le vas a comprar.</p>
        <a href="index.php?ruta=proveedores/crear" class="btn btn-primary">+ Nuevo proveedor</a></div>
<?php elseif (empty($repuestos)): ?>
    <div class="card"><p style="color:var(--text-muted); margin-bottom:12px;">Primero registra los repuestos del catálogo del taller.</p>
        <a href="index.php?ruta=repuestos/crear" class="btn btn-primary">+ Agregar repuesto</a></div>
<?php else: ?>
<div class="card" style="max-width:820px; margin:0 auto">
    <?php if (!empty($error)): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST" action="index.php?ruta=compras/crear" id="form-compra">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <div class="form-group">
            <label class="form-label">Proveedor</label>
            <select name="idProveedor" class="form-control" required>
                <option value="">— Elige —</option>
                <?php foreach ($proveedores as $p): ?>
                    <option value="<?= (int) $p['IdProveedor'] ?>" <?= (int) $previo['IdProveedor'] === (int) $p['IdProveedor'] ? 'selected' : '' ?>><?= htmlspecialchars($p['Nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <label class="form-label">Repuestos que se piden</label>
        <div id="lineas"></div>
        <button type="button" class="btn btn-secondary" id="agregar-linea" style="margin:8px 0 16px;">+ Agregar otro repuesto</button>

        <div class="form-group">
            <label class="form-label">Observaciones (opcional)</label>
            <input type="text" name="observaciones" class="form-control" maxlength="255" value="<?= htmlspecialchars($previo['Observaciones']) ?>" placeholder="Ej: entrega acordada para el viernes">
        </div>
        <div class="form-acciones">
            <a href="index.php?ruta=compras" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">Registrar pedido</button>
        </div>
    </form>
</div>

<template id="plantilla-linea">
    <div class="linea-compra" style="display:grid; grid-template-columns: 1fr 110px 130px 40px; gap:8px; margin-bottom:8px; align-items:center;">
        <select name="repuesto[]" class="form-control">
            <option value="0">— Repuesto —</option>
            <?php foreach ($repuestos as $r): ?>
                <option value="<?= (int) $r['IdRepuesto'] ?>"><?= htmlspecialchars($r['NombreRepuesto']) ?> (stock <?= (int) $r['Stock'] ?>)</option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="cantidad[]" class="form-control" min="1" max="100000" placeholder="Cant.">
        <input type="number" name="costo[]" class="form-control" min="0" step="0.01" placeholder="Costo c/u $">
        <button type="button" class="btn btn-danger quitar-linea" style="padding:6px 0;" title="Quitar">✕</button>
    </div>
</template>
<script>
(function () {
    var cont = document.getElementById('lineas'), tpl = document.getElementById('plantilla-linea');
    var previas = <?= json_encode($previo['Lineas'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    function agregar(d) {
        var n = tpl.content.firstElementChild.cloneNode(true);
        if (d) {
            n.querySelector('select').value = d.IdRepuesto || 0;
            n.querySelector('[name="cantidad[]"]').value = d.Cantidad || '';
            n.querySelector('[name="costo[]"]').value = d.Costo || '';
        }
        cont.appendChild(n);
    }
    document.getElementById('agregar-linea').addEventListener('click', function () { agregar(); });
    cont.addEventListener('click', function (e) {
        if (e.target.classList.contains('quitar-linea') && cont.children.length > 1) e.target.closest('.linea-compra').remove();
    });
    (previas.length ? previas : [null]).forEach(agregar);
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/../partials/footer.php'; ?>
