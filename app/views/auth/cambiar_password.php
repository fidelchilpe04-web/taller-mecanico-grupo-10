<?php
// Cambiar contraseña con la sesión iniciada. Cliente usa su layout; el personal, el del taller.
include __DIR__ . '/../partials/' . ($esCliente ? 'header_cliente.php' : 'header.php');
?>

<div class="header-seccion">
    <h2 class="titulo-seccion">Cambiar contraseña</h2>
    <?php if ($esCliente): ?>
        <a href="index.php?ruta=cliente/panel" class="btn btn-secondary">← Mi panel</a>
    <?php endif; ?>
</div>

<div class="card" style="max-width: 520px; margin: 0 auto">
    <?php if (!empty($error)): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php?ruta=auth/cambiar-password" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group">
            <label class="form-label">Contraseña actual</label>
            <input type="password" name="password_actual" class="form-control" required autocomplete="current-password">
        </div>
        <div class="form-group">
            <label class="form-label">Nueva contraseña (mínimo 8 caracteres)</label>
            <input type="password" name="password_nueva" class="form-control" minlength="8" required autocomplete="new-password">
        </div>
        <div class="form-group">
            <label class="form-label">Confirmar nueva contraseña</label>
            <input type="password" name="password_confirmar" class="form-control" minlength="8" required autocomplete="new-password">
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;">Guardar nueva contraseña</button>
    </form>
</div>

<?php include __DIR__ . '/../partials/' . ($esCliente ? 'footer_cliente.php' : 'footer.php'); ?>
