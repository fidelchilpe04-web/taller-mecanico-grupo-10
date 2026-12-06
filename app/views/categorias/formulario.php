<?php include __DIR__ . '/../partials/header.php'; ?>

<div class="header-seccion"><h2 class="titulo-seccion"><?= $esEditar ? 'Editar categoría' : 'Nueva categoría' ?></h2></div>

<div class="card" style="max-width:600px; margin:0 auto">
    <?php if (!empty($error)): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST" action="index.php?ruta=<?= $esEditar ? 'categorias/editar&id=' . (int) $id : 'categorias/crear' ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <div class="form-group">
            <label class="form-label">Nombre</label>
            <input type="text" name="nombre" class="form-control" maxlength="60" required value="<?= htmlspecialchars($datos['Nombre']) ?>">
        </div>
        <div class="form-group">
            <label class="form-label">¿Dónde se puede usar?</label>
            <select name="ambito" class="form-control">
                <option value="Ambos" <?= $datos['Ambito'] === 'Ambos' ? 'selected' : '' ?>>Repuestos y promociones</option>
                <option value="Repuestos" <?= $datos['Ambito'] === 'Repuestos' ? 'selected' : '' ?>>Solo repuestos</option>
                <option value="Promociones" <?= $datos['Ambito'] === 'Promociones' ? 'selected' : '' ?>>Solo promociones</option>
            </select>
        </div>
        <div class="form-acciones">
            <a href="index.php?ruta=categorias" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar</button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
