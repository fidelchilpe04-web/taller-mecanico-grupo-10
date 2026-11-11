<?php
use App\Core\Csrf;
include __DIR__ . '/../partials/header.php';
$csrfToken = Csrf::token();
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Registrar Nuevo Usuario</h2>
</div>

<div class="card" style="max-width: 500px; margin: 0 auto;">
    <?php if (!empty($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($ok)): ?>
        <div class="alert-error" style="border-left-color: var(--ok); color: var(--ok);">
            Usuario creado correctamente.
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?ruta=auth/registrar">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group">
            <label class="form-label">Nombre</label>
            <input type="text" name="nombre" class="form-control" required>
        </div>

        <div class="form-group">
            <label class="form-label">Correo</label>
            <input type="email" name="correo" class="form-control" required>
        </div>

        <div class="form-group">
            <label class="form-label">Contraseña (mínimo 8 caracteres)</label>
            <input type="password" name="password" class="form-control" minlength="8" required>
        </div>

        <div class="form-group">
            <label class="form-label">Rol</label>
            <select name="rol" class="form-control" required>
                <option value="Recepcion">Recepción</option>
                <option value="Mecanico">Mecánico</option>
                <option value="Admin">Admin</option>
            </select>
        </div>

        <div class="form-acciones">
            <a href="index.php?ruta=inicio" class="btn btn-secondary">Volver</a>
            <button type="submit" class="btn btn-primary">Crear Usuario</button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../partials/footer.php'; ?>
