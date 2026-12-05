<?php
include __DIR__ . '/../partials/' . ($esCliente ? 'header_cliente.php' : 'header.php');
?>

<div class="header-seccion"><h2 class="titulo-seccion">Cambiar correo</h2></div>

<div class="card" style="max-width: 520px; margin: 0 auto">
    <?php if (!empty($error)): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <p style="color:var(--text-muted); font-size:.9rem; margin-bottom:16px;">
        Correo actual: <strong><?= htmlspecialchars($correoActual) ?></strong><br>
        Para cambiarlo, escribe tu contraseña actual. Luego enviaremos un código de 6 dígitos al correo nuevo
        y el cambio se aplica cuando lo ingreses.
    </p>
    <form method="POST" action="index.php?ruta=cuenta/correo" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <div class="form-group">
            <label class="form-label">Contraseña actual</label>
            <input type="password" name="password_actual" class="form-control" required autocomplete="current-password">
        </div>
        <div class="form-group">
            <label class="form-label">Correo nuevo</label>
            <input type="email" name="correo_nuevo" class="form-control" maxlength="100" required
                   value="<?= htmlspecialchars($nuevo) ?>" placeholder="nuevo@correo.com">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Enviar código al correo nuevo</button>
    </form>
</div>
<script src="js/mostrar-password.js"></script>

<?php include __DIR__ . '/../partials/' . ($esCliente ? 'footer_cliente.php' : 'footer.php'); ?>
