<?php
$tituloPagina = 'Confirma tu correo';
include __DIR__ . '/../partials/header_auth.php';
?>
            <p style="color:var(--text-muted); font-size:.9rem; margin-bottom:18px;">
                Enviamos un código de 6 dígitos a <strong><?= htmlspecialchars($correoOculto) ?></strong>.
                Vence en 10 minutos.
            </p>

            <?php if (!empty($modoLog)): ?>
                <div class="alert-info" style="font-size:.85rem;">
                    Modo desarrollo (<code>MAIL_DRIVER=log</code>): no se envía correo real; el código está en
                    <code>storage/correos.log</code>.
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?ruta=auth/verificar-correo">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <div class="form-group">
                    <label class="form-label">Código de verificación</label>
                    <input type="text" name="codigo" class="form-control input-codigo" required autofocus
                           inputmode="numeric" pattern="\d{6}" maxlength="6" autocomplete="one-time-code" placeholder="000000">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Confirmar correo</button>
            </form>

            <form method="POST" action="index.php?ruta=auth/reenviar-codigo" style="margin-top:14px; text-align:center;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="proposito" value="verificar_correo">
                <button type="submit" class="btn-link">¿No te llegó? Reenviar código</button>
            </form>

            <p style="text-align:center; margin-top:12px; font-size:.9rem;">
                <a href="index.php?ruta=auth/login">Confirmar después e iniciar sesión</a>
            </p>
<?php include __DIR__ . '/../partials/footer_auth.php'; ?>
