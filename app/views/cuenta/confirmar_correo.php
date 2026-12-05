<?php
include __DIR__ . '/../partials/' . ($esCliente ? 'header_cliente.php' : 'header.php');
?>

<div class="header-seccion"><h2 class="titulo-seccion">Confirmar correo nuevo</h2></div>

<div class="card" style="max-width: 520px; margin: 0 auto">
    <?php if (!empty($error)): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if (!empty($modoLog)): ?>
        <div class="alert-info" style="font-size:.85rem;">Modo desarrollo (<code>MAIL_DRIVER=log</code>): el código está en <code>storage/correos.log</code>.</div>
    <?php endif; ?>
    <p style="color:var(--text-muted); font-size:.9rem; margin-bottom:16px;">
        Enviamos un código a <strong><?= htmlspecialchars($correoNuevo) ?></strong> (vence en 10 minutos).
        Hasta que lo ingreses, tu correo actual sigue siendo el mismo.
    </p>
    <form method="POST" action="index.php?ruta=cuenta/correo/confirmar" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <div class="form-group">
            <label class="form-label">Código de verificación</label>
            <input type="text" name="codigo" class="form-control input-codigo" required autofocus
                   inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Confirmar cambio de correo</button>
    </form>
    <div style="display:flex; justify-content:space-between; margin-top:14px; font-size:.9rem;">
        <form method="POST" action="index.php?ruta=cuenta/correo/confirmar">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="accion" value="reenviar">
            <button type="submit" class="btn-link">Reenviar código</button>
        </form>
        <form method="POST" action="index.php?ruta=cuenta/correo/confirmar">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="accion" value="cancelar">
            <button type="submit" class="btn-link">Cancelar</button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../partials/' . ($esCliente ? 'footer_cliente.php' : 'footer.php'); ?>
