<?php include __DIR__ . '/../partials/header.php'; ?>

<div class="header-seccion"><h2 class="titulo-seccion"><?= $esEditar ? 'Editar proveedor' : 'Nuevo proveedor' ?></h2></div>

<div class="card" style="max-width:600px; margin:0 auto">
    <?php if (!empty($error)): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST" action="index.php?ruta=<?= $esEditar ? 'proveedores/editar&id=' . (int) $proveedor['IdProveedor'] : 'proveedores/crear' ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <div class="form-group">
            <label class="form-label">Nombre del proveedor / distribuidor</label>
            <input type="text" name="nombre" class="form-control" maxlength="100" required value="<?= htmlspecialchars((string) $proveedor['Nombre']) ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Teléfono (opcional)</label>
            <input type="text" name="telefono" class="form-control" inputmode="numeric" maxlength="15" value="<?= htmlspecialchars((string) ($proveedor['Telefono'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Correo (opcional)</label>
            <input type="email" name="correo" class="form-control" maxlength="100" value="<?= htmlspecialchars((string) ($proveedor['Correo'] ?? '')) ?>">
        </div>
        <div class="form-acciones">
            <a href="index.php?ruta=proveedores" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar</button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
