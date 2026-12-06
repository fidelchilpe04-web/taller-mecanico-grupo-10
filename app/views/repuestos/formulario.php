<?php 
include __DIR__ . '/../partials/header.php'; 

// Evalúa si se está pasando un repuesto existente para edición o si es un registro nuevo
$esEditar = isset($repuesto) && $repuesto !== null; 
$action = $esEditar 
    ? 'index.php?ruta=repuestos/editar&id=' . (int) $repuesto['IdRepuesto'] 
    : 'index.php?ruta=repuestos/crear'; 

$csrfToken = (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['csrf_token']))
    ? $_SESSION['csrf_token']
    : '';
?>

<div class="header-seccion">
    <h2 class="titulo-seccion"><?= $esEditar ? 'Modificar Repuesto' : 'Ingresar Nuevo Repuesto' ?></h2>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto">
    <form method="POST" action="<?= $action ?>">
        <!-- Token de Seguridad CSRF -->
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <!-- Campo Nombre del Repuesto -->
        <div class="form-group">
            <label class="form-label">Nombre del Repuesto</label>
            <!-- IMPORTANTE: el controlador lee $_POST['nombre'], no 'nombreRepuesto'.
                 Con el name equivocado, el nombre se guardaba siempre vacío. -->
            <input type="text" name="nombre" class="form-control" required 
                   value="<?= $esEditar ? htmlspecialchars($repuesto['NombreRepuesto']) : '' ?>">
        </div>

        <!-- Campo Precio Unitario -->
        <div class="form-group">
            <label class="form-label">Precio Unitario ($)</label>
            <input type="number" name="precioUnitario" class="form-control" step="0.01" min="0" placeholder="0.00" required 
                   value="<?= $esEditar ? htmlspecialchars($repuesto['PrecioUnitario']) : '' ?>">
        </div>

        <div class="form-group">
            <label class="form-label">Categoría</label>
            <select name="idCategoria" class="form-control">
                <option value="">Sin categoría</option>
                <?php foreach (($categorias ?? []) as $c): ?>
                    <option value="<?= (int) $c['IdCategoria'] ?>" <?= $esEditar && (int) ($repuesto['IdCategoria'] ?? 0) === (int) $c['IdCategoria'] ? 'selected' : '' ?>><?= htmlspecialchars($c['Nombre']) ?></option>
                <?php endforeach; ?>
            </select>
            <small style="color: var(--text-muted); font-size:.8rem;">Se administran en <a href="index.php?ruta=categorias">Categorías</a>.</small>
        </div>

        <?php if (!$esEditar): ?>
        <!-- Solo al crear: queda como el primer movimiento de inventario del repuesto. -->
        <div class="form-group">
            <label class="form-label">Cantidad inicial en stock</label>
            <input type="number" name="stock" class="form-control" min="0" placeholder="0" required value="0">
            <small style="color: var(--text-muted); font-size:.8rem;">Después, el stock sube con las compras recibidas y baja al usarse en órdenes.</small>
        </div>
        <?php else: ?>
        <p style="color: var(--text-muted); font-size:.85rem; margin-bottom:16px;">
            Stock actual: <strong><?= (int) $repuesto['Stock'] ?></strong>. Para cambiarlo registra una compra o, si es una corrección,
            un ajuste desde <a href="index.php?ruta=repuestos/movimientos&id=<?= (int) $repuesto['IdRepuesto'] ?>">Movimientos</a>.
        </p>
        <?php endif; ?>

        <!-- Botones de Control -->
        <div class="form-acciones">
            <a href="index.php?ruta=repuestos" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar Repuesto</button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
