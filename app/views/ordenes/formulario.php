<?php 
include __DIR__ . '/../partials/header.php'; 

// Detecta si es una edición o una orden nueva
$esEditar = isset($orden) && $orden !== null;
$action = $esEditar
    ? 'index.php?ruta=ordenes/editar&id=' . (int) $orden['IdOrden']
    : 'index.php?ruta=ordenes/crear';

$csrfToken = (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['csrf_token']))
    ? $_SESSION['csrf_token']
    : '';
?>

<div class="header-seccion">
    <h2 class="titulo-seccion"><?= $esEditar ? 'Editar Órden #' . (int) $orden['IdOrden'] : 'Abrir Órden de Trabajo' ?></h2>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto;">
    <form method="POST" action="<?= $action ?>">
        <!-- Token de Seguridad CSRF -->
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <!-- Fecha de Ingreso automatizada -->
        <div class="form-group">
            <label class="form-label">Fecha de Ingreso</label>
            <input type="date" name="fechaIngreso" class="form-control" required 
                   value="<?= $esEditar ? htmlspecialchars(date('Y-m-d', strtotime($orden['FechaIngreso']))) : date('Y-m-d') ?>">
        </div>

        <!-- Selector de Vehículo vinculado -->
        <div class="form-group">
            <label class="form-label">Vehículo</label>
            <select name="idVehiculo" class="form-control" required>
                <option value="">-- Seleccione el Vehículo --</option>
                <?php foreach ($vehiculos as $v): ?>
                    <!-- IMPORTANTE: el controlador hace (int) $_POST['idVehiculo'] y lo
                         inserta como FOREIGN KEY. Debe ser el IdVehiculo numérico, no la
                         Placa: con la Placa, el cast a (int) da 0 y la BD rechaza el
                         INSERT por violar la FK (0 no existe en Vehiculos). -->
                    <option value="<?= (int) $v->getIdVehiculo() ?>" 
                        <?= ($esEditar && (int) $orden['IdVehiculo'] === (int) $v->getIdVehiculo()) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($v->getPlaca() . ' - ' . $v->getMarca() . ' ' . $v->getModelo() . ' (' . $v->getDueno() . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Selector de Mecánico (opcional: el negocio permite "sin asignar") -->
        <div class="form-group">
            <label class="form-label">Mecánico Responsable</label>
            <select name="idMecanico" class="form-control">
                <option value="">Sin asignar todavía</option>
                <?php foreach ($mecanicos as $m): ?>
                    <option value="<?= (int) $m['IdMecanico'] ?>" 
                        <?= ($esEditar && !empty($orden['IdMecanico']) && (int) $orden['IdMecanico'] === (int) $m['IdMecanico']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($m['Nombre'] . (!empty($m['Especialidad']) ? ' - ' . $m['Especialidad'] : '')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if ($esEditar): ?>
        <!-- Estado del trabajo: solo visible al editar. Una orden nueva
             siempre nace en 'Ingresado' (lo fija el Controller); mostrarlo
             aquí evita que al guardar una edición se resetee el estado. -->
        <div class="form-group">
            <label class="form-label">Estado del Trabajo</label>
            <select name="estado" class="form-control" required>
                <?php foreach (['Ingresado', 'En revision', 'En reparacion', 'Reparado', 'Entregado'] as $est): ?>
                    <option value="<?= $est ?>" <?= $orden['Estado'] === $est ? 'selected' : '' ?>>
                        <?= $est ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>

        <!-- Costo Estimado decimal (opcional: la BD permite NULL) -->
        <div class="form-group">
            <label class="form-label">Costo Estimado ($)</label>
            <input type="number" name="costoEstimado" class="form-control" step="0.01" min="0" placeholder="0.00" 
                   value="<?= $esEditar && $orden['CostoEstimado'] !== null ? htmlspecialchars((string) $orden['CostoEstimado']) : '' ?>">
        </div>

        <!-- Área de Descripción de Falla -->
        <div class="form-group">
            <label class="form-label">Descripción de la Falla / Trabajo a Realizar</label>
            <textarea name="descripcionFalla" class="form-control" style="height: 100px;" placeholder="Detalle los síntomas o requerimientos..." required><?= $esEditar ? htmlspecialchars($orden['DescripcionFalla']) : '' ?></textarea>
        </div>

        <!-- Botonera -->
        <div class="form-acciones">
            <a href="index.php?ruta=ordenes" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary"><?= $esEditar ? 'Guardar Cambios' : 'Crear Órden' ?></button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
