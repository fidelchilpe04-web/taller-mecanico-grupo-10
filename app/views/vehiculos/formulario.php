<?php 
include __DIR__ . '/../partials/header.php'; 

// Detecta si es una edición o un registro nuevo
$esEditar = isset($vehiculo) && $vehiculo !== null; 
// IMPORTANTE: el controlador espera (int) $_GET['id'], por eso aquí va el
// IdVehiculo (numérico) y NO la Placa. Usar la Placa convierte el id en 0
// y el guardado de la edición apunta al vehículo equivocado (o a ninguno).
$action = $esEditar 
    ? 'index.php?ruta=vehiculos/editar&id=' . (int) $vehiculo->getIdVehiculo() 
    : 'index.php?ruta=vehiculos/crear'; 

$csrfToken = (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['csrf_token']))
    ? $_SESSION['csrf_token']
    : '';
?>

<div class="header-seccion">
    <h2 class="titulo-seccion"><?= $esEditar ? 'Editar Vehículo' : 'Registrar Nuevo Vehículo' ?></h2>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto">
    <form method="POST" action="<?= $action ?>" class="form-validar">
        <!-- Token de Seguridad CSRF -->
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <!-- Campo Placa -->
        <div class="form-group">
            <label class="form-label">Placa</label>
            <input type="text" name="placa" class="form-control" placeholder="ABC1234" 
                   required maxlength="7" minlength="7" 
                   <?= $esEditar ? 'readonly style="opacity: 0.6"' : '' ?> 
                   value="<?= $esEditar ? htmlspecialchars($vehiculo->getPlaca()) : '' ?>">
        </div>

        <!-- Campo Marca -->
        <div class="form-group">
            <label class="form-label">Marca</label>
            <input type="text" name="marca" class="form-control" required 
                   value="<?= $esEditar ? htmlspecialchars($vehiculo->getMarca()) : '' ?>">
        </div>

        <!-- Campo Modelo -->
        <div class="form-group">
            <label class="form-label">Modelo</label>
            <input type="text" name="modelo" class="form-control" required 
                   value="<?= $esEditar ? htmlspecialchars($vehiculo->getModelo()) : '' ?>">
        </div>

        <!-- Campo Año -->
        <div class="form-group">
            <label class="form-label">Año</label>
            <input type="number" name="anio" class="form-control" required min="1980" 
                   max="<?= date('Y') + 1 ?>" 
                   value="<?= $esEditar && $vehiculo->getAnio() !== null ? htmlspecialchars((string) $vehiculo->getAnio()) : '' ?>">
        </div>

        <!-- Campo Nombre del Dueño -->
        <div class="form-group">
            <label class="form-label">Nombre del Dueño</label>
            <input type="text" name="dueno" class="form-control" required 
                   value="<?= $esEditar ? htmlspecialchars($vehiculo->getDueno()) : '' ?>">
        </div>

        <!-- Campo Teléfono del Dueño -->
        <div class="form-group">
            <label class="form-label">Teléfono del Dueño</label>
            <input type="tel" name="telefonoDueno" class="form-control" required 
                   pattern="[0-9]{9,10}" placeholder="0999999999" 
                   value="<?= $esEditar ? htmlspecialchars($vehiculo->getTelefonoDueno()) : '' ?>">
        </div>

        <!-- Botones de Acción -->
        <div class="form-acciones">
            <a href="index.php?ruta=vehiculos" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <?= $esEditar ? 'Guardar Cambios' : 'Registrar Vehículo' ?>
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>