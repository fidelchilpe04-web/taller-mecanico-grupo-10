<?php
include __DIR__ . '/../partials/' . ($esCliente ? 'header_cliente.php' : 'header.php');
?>

<div class="header-seccion"><h2 class="titulo-seccion">Confirmar mi correo</h2></div>

<div class="card" style="max-width: 520px; margin: 0 auto">
    <?php if (!empty($error)): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if (!empty($modoLog)): ?>
        <div class="alert-info" style="font-size:.85rem;">Modo desarrollo (<code>MAIL_DRIVER=log</code>): el código está en <code>storage/correos.log</code>.</div>
    <?php endif; ?>
    <p style="color:var(--text-muted); font-size:.9rem; margin-bottom:16px;">
        Te enviaremos un código de 6 dígitos a <strong><?= htmlspecialchars($correo) ?></strong>.
        Confirmarlo es lo que te permitirá recuperar tu contraseña si algún día la olvidas.
    </p>
    <form method="POST" action="index.php?ruta=cuenta/verificar-correo" style="margin-bottom:18px;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <input type="hidden" name="accion" value="enviar">
        <button type="submit" class="btn btn-secondary" style="width:100%;">Enviarme un código</button>
    </form>
    <form method="POST" action="index.php?ruta=cuenta/verificar-correo" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <div class="form-group">
            <label class="form-label">Código de verificación</label>
            <input type="text" name="codigo" class="form-control input-codigo" required
                   inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Confirmar correo</button>
    </form>
</div>

<?php include __DIR__ . '/../partials/' . ($esCliente ? 'footer_cliente.php' : 'footer.php'); ?>
