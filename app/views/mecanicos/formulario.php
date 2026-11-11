<?php 
include __DIR__ . '/../partials/header.php'; 

// Evalúa si se está pasando un mecánico existente para edición o si es un registro nuevo
$esEditar = isset($mecanico) && $mecanico !== null; 
$action = $esEditar 
    ? 'index.php?ruta=mecanicos/editar&id=' . (int) $mecanico['IdMecanico'] 
    : 'index.php?ruta=mecanicos/crear'; 

$csrfToken = (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['csrf_token']))
    ? $_SESSION['csrf_token']
    : '';
?>

<div class="header-seccion">
    <h2 class="titulo-seccion"><?= $esEditar ? 'Editar Mecánico' : 'Registrar Mecánico' ?></h2>
</div>

<div class="card" style="max-width: 600px; margin: 0 auto">
    <form method="POST" action="<?= $action ?>" class="form-validar">
        <!-- Token de Seguridad CSRF -->
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <!-- Campo Nombre -->
        <div class="form-group">
            <label class="form-label">Nombre completo</label>
            <input type="text" name="nombre" class="form-control" required 
                   value="<?= $esEditar ? htmlspecialchars($mecanico['Nombre']) : '' ?>">
        </div>

        <!-- Campo Teléfono -->
        <div class="form-group">
            <label class="form-label">Teléfono</label>
            <input type="tel" name="telefono" class="form-control" required 
                   pattern="[0-9]{9,10}" placeholder="0999999999" 
                   value="<?= $esEditar ? htmlspecialchars($mecanico['Telefono']) : '' ?>">
        </div>

        <!-- Campo Especialidad -->
        <div class="form-group">
            <label class="form-label">Especialidad</label>
            <input type="text" name="especialidad" class="form-control" 
                   placeholder="Motor, frenos, electricidad..." 
                   value="<?= $esEditar && !empty($mecanico['Especialidad']) ? htmlspecialchars($mecanico['Especialidad']) : '' ?>">
        </div>

        <!-- Campo IdUsuario: vínculo opcional con una cuenta de login -->
        <div class="form-group">
            <label class="form-label">ID de usuario (opcional)</label>
            <input type="number" name="idUsuario" class="form-control" min="1" 
                   placeholder="Déjalo vacío si no tiene cuenta propia"
                   value="<?= $esEditar && !empty($mecanico['IdUsuario']) ? (int) $mecanico['IdUsuario'] : '' ?>">
            <small style="color: var(--text-muted); font-size: .8rem; display: block; margin-top: 6px;">
                Solo si este mecánico ya tiene una cuenta creada por el rol de Seguridad
                (tabla <code>Usuarios</code>). Va el <code>IdUsuario</code> numérico, no el correo.
            </small>
        </div>

        <!-- Botones de Acción -->
        <div class="form-acciones">
            <a href="index.php?ruta=mecanicos" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                <?= $esEditar ? 'Guardar Cambios' : 'Registrar Mecánico' ?>
            </button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
