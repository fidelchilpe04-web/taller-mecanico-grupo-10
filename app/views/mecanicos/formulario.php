<?php 
include __DIR__ . '/../partials/header.php'; 

// Edición = el mecánico trae su IdMecanico. Si el formulario se vuelve a mostrar por un
// error al crear, $mecanico trae lo escrito pero sin IdMecanico (sigue siendo "nuevo").
$esEditar = isset($mecanico['IdMecanico']);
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
    <?php if (!empty($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= $action ?>" class="form-validar">
        <!-- Token de Seguridad CSRF -->
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <!-- Campo Nombre -->
        <div class="form-group">
            <label class="form-label">Nombre completo</label>
            <input type="text" name="nombre" class="form-control" required 
                   value="<?= htmlspecialchars((string) ($mecanico['Nombre'] ?? '')) ?>">
        </div>

        <!-- Campo Teléfono -->
        <div class="form-group">
            <label class="form-label">Teléfono</label>
            <input type="tel" name="telefono" class="form-control" required 
                   pattern="[0-9]{9,10}" placeholder="0999999999" 
                   value="<?= htmlspecialchars((string) ($mecanico['Telefono'] ?? '')) ?>">
        </div>

        <!-- Campo Especialidad -->
        <div class="form-group">
            <label class="form-label">Especialidad</label>
            <input type="text" name="especialidad" class="form-control" 
                   placeholder="Motor, frenos, electricidad..." 
                   value="<?= htmlspecialchars((string) ($mecanico['Especialidad'] ?? '')) ?>">
        </div>

        <!-- ¿Tiene cuenta? Sí/No. Con «Sí» se escribe el CORREO de la cuenta y el sistema
             comprueba que exista (no hace falta conocer ningún ID ni abrir la base de datos). -->
        <div class="form-group">
            <label class="form-label">¿Tiene cuenta para entrar al sistema?</label>
            <select name="tieneCuenta" id="tieneCuenta" class="form-control">
                <option value="no" <?= empty($tieneCuenta) ? 'selected' : '' ?>>No (no tendrá acceso propio)</option>
                <option value="si" <?= !empty($tieneCuenta) ? 'selected' : '' ?>>Sí (ya tiene una cuenta con rol Mecánico)</option>
            </select>
        </div>

        <div class="form-group" id="bloque-cuenta" style="<?= !empty($tieneCuenta) ? '' : 'display:none;' ?>">
            <label class="form-label">Correo de su cuenta</label>
            <input type="email" name="correoCuenta" id="correoCuenta" class="form-control"
                   maxlength="100" placeholder="mecanico@correo.com"
                   value="<?= htmlspecialchars((string) ($correoCuenta ?? '')) ?>">
            <small style="color: var(--text-muted); font-size: .8rem; display: block; margin-top: 6px;">
                El sistema comprueba que exista esa cuenta, que sea de rol Mecánico y que no esté
                vinculada a otro mecánico. Si todavía no la tiene, créala primero en la sección
                <strong>Usuarios</strong>.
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

<script>
// Muestra el campo de correo solo cuando se elige «Sí» en «¿Tiene cuenta?».
(function () {
    var selector = document.getElementById('tieneCuenta');
    var bloque   = document.getElementById('bloque-cuenta');
    var correo   = document.getElementById('correoCuenta');

    function actualizar() {
        var si = selector.value === 'si';
        bloque.style.display = si ? '' : 'none';
        correo.required = si;
    }
    selector.addEventListener('change', actualizar);
    actualizar();
})();
</script>

<?php include __DIR__ . '/../partials/footer.php'; ?>
