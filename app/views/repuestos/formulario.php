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

        <!-- Campo Cantidad / Stock -->
        <div class="form-group">
            <label class="form-label">Cantidad Inicial en Stock</label>
            <input type="number" name="stock" class="form-control" min="0" placeholder="0" required 
                   value="<?= $esEditar ? htmlspecialchars($repuesto['Stock']) : '' ?>">
        </div>

        <!-- Botones de Control -->
        <div class="form-acciones">
            <a href="index.php?ruta=repuestos" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">Guardar Repuesto</button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
